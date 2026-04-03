#!/usr/bin/env python3
"""
Protein Analysis Pipeline
Uses NCBI Entrez for fetching, Clustal Omega for MSA,
and EMBOSS tools (pepstats, patmatmotifs, cons, infoalign,
plotcon, prettyplot) for all downstream analysis.
"""

import sys
import os
import json
import re
import base64
import tempfile
import subprocess

from Bio import Entrez, SeqIO

# 1. Input arguments
if len(sys.argv) < 4:
    print(json.dumps({"error": "Usage: pipeline_all_json.py <protein_family> <taxonomic_group> <max_sequences>"}))
    sys.exit(1)

protein_family  = sys.argv[1]
taxonomic_group = sys.argv[2]
max_sequences   = int(sys.argv[3])

Entrez.email = "s2095264@ed.ac.uk"

# Helper to run subprocess commands
def run(cmd, label):
    result = subprocess.run(cmd, capture_output=True, text=True)
    if result.returncode != 0:
        print(json.dumps({"error": f"{label} failed: {result.stderr}"}))
        sys.exit(1)
    return result

# 2. Fetch sequences from NCBI Entrez
query = f"{protein_family}[Protein Name] AND {taxonomic_group}[Organism]"

handle = Entrez.esearch(db="protein", term=query, retmax=max_sequences, usehistory="y")
search_results = Entrez.read(handle)
handle.close()

id_list = search_results.get("IdList", [])
if len(id_list) < 2:
    print(json.dumps({
        "error": f"Only {len(id_list)} sequence(s) found for '{query}'. Need at least 2 for alignment."
    }))
    sys.exit(1)

handle = Entrez.efetch(db="protein", id=id_list, rettype="fasta", retmode="text")
sequences = list(SeqIO.parse(handle, "fasta"))
handle.close()
sequences = sequences[:max_sequences]

# Set up temp directory and write input FASTA
tmp_dir = tempfile.mkdtemp()
fasta_path = os.path.join(tmp_dir, "input.fasta")
SeqIO.write(sequences, fasta_path, "fasta")

# Define all output paths
aln_path        = os.path.join(tmp_dir, "aligned.fasta")
dnd_path        = os.path.join(tmp_dir, "guidetree.dnd")
consensus_path  = os.path.join(tmp_dir, "consensus.fasta")
infoalign_out   = os.path.join(tmp_dir, "infoalign.txt")
plotcon_base    = os.path.join(tmp_dir, "plotcon")
prettyplot_base = os.path.join(tmp_dir, "prettyplot")
pepstats_out    = os.path.join(tmp_dir, "pepstats.txt")

# 3. Clustal Omega - multiple sequence alignment
run([
    "clustalo",
    "-i", fasta_path,
    "-o", aln_path,
    "--guidetree-out", dnd_path,
    "--force"
], "Clustal Omega")

# 4. EMBOSS cons - majority-rule consensus sequence
run([
    "cons",
    "-sequence",  aln_path,
    "-outseq",    consensus_path,
    "-plurality", "0.5",
    "-identity",  "0",
    "-auto",
], "EMBOSS cons")

consensus_sequence = ""
if os.path.exists(consensus_path):
    recs = list(SeqIO.parse(consensus_path, "fasta"))
    if recs:
        consensus_sequence = f">{recs[0].id}\n{str(recs[0].seq)}"

# 5. EMBOSS infoalign - per-sequence alignment statistics
run([
    "infoalign",
    "-sequence", aln_path,
    "-outfile",  infoalign_out,
    "-html",     "N",
    "-auto",
], "EMBOSS infoalign")

msa_statistics = []
if os.path.exists(infoalign_out):
    with open(infoalign_out) as f:
        for line in f:
            line = line.strip()
            if not line or line.startswith("#"):
                continue
            parts = line.split()
            if len(parts) >= 8:
                # Header comes as fasta::/tmp/.../aligned.fasta:KAI6077391.1
                # Extract just the accession after the last colon
                raw_header = parts[0]
                clean_header = raw_header.split(":")[-1] if ":" in raw_header else raw_header
                msa_statistics.append({
                    "sequence_header": clean_header,
                    "identity_pct": float(parts[7]) if parts[7].replace('.','',1).replace('-','',1).isdigit() else 0.0,
                    "gaps": int(parts[3]) if parts[3].isdigit() else 0
                })

# 6. EMBOSS plotcon - sliding-window conservation plot
run([
    "plotcon",
    "-sequences", aln_path,
    "-winsize",  "4",
    "-graph",    "png",
    "-goutfile", plotcon_base,
    "-auto",
], "EMBOSS plotcon")

plotcon_base64 = ""
for candidate in [plotcon_base + ".1.png", plotcon_base + ".png"]:
    if os.path.exists(candidate):
        with open(candidate, "rb") as f:
            plotcon_base64 = base64.b64encode(f.read()).decode("utf-8")
        break

# 7. EMBOSS prettyplot - colour-coded alignment image
run([
    "prettyplot",
    "-sequences",       aln_path,
    "-graph",           "png",
    "-goutfile",        prettyplot_base,
    "-residuesperline", "60",
    "-blocksperline",   "1",
    "-consensus",       "Y",
    "-name",            "Y",
    "-number",          "Y",
    "-auto",
], "EMBOSS prettyplot")

prettyplot_base64 = ""
for candidate in [prettyplot_base + ".1.png", prettyplot_base + ".png"]:
    if os.path.exists(candidate):
        with open(candidate, "rb") as f:
            prettyplot_base64 = base64.b64encode(f.read()).decode("utf-8")
        break

# 8. EMBOSS pepstats - physicochemical properties
run([
    "pepstats",
    "-sequence", fasta_path,
    "-outfile",  pepstats_out,
    "-auto",
], "EMBOSS pepstats")

sequence_properties = []
if os.path.exists(pepstats_out):
    with open(pepstats_out) as f:
        content = f.read()

    blocks = re.split(r"PEPSTATS of\s+", content)
    for block in blocks:
        if not block.strip():
            continue
        header = block.split()[0] if block.split() else "unknown"
        mw_match = re.search(r"Molecular weight\s*=\s*([\d.]+)", block)
        pi_match = re.search(r"Isoelectric Point\s*=\s*([\d.]+)", block)
        charge_match = re.search(r"Charge\s*=\s*([+-]?[\d.]+)", block)
        sequence_properties.append({
            "header": header,
            "molecular_weight": float(mw_match.group(1)) if mw_match else 0.0,
            "isoelectric_point": float(pi_match.group(1)) if pi_match else 0.0,
            "charge": float(charge_match.group(1)) if charge_match else 0.0
        })

# 9. EMBOSS patmatmotifs - PROSITE motif scan
motifs = []
for rec in sequences:
    single_fasta = os.path.join(tmp_dir, f"{rec.id}_single.fasta")
    single_out   = os.path.join(tmp_dir, f"{rec.id}_motifs.txt")
    SeqIO.write([rec], single_fasta, "fasta")

    result = subprocess.run([
        "patmatmotifs",
        "-sequence", single_fasta,
        "-outfile",  single_out,
        "-full",     "Y",
        "-auto",
    ], capture_output=True, text=True)

    if result.returncode != 0:
        continue
    if not os.path.exists(single_out):
        continue

    with open(single_out) as f:
        report = f.read()

    # Parse the EMBOSS report format
    # Each hit has lines like:
    #   Motif = AMIDATION (accession PS00009)
    #   Start = position 100 of sequence
    #   End = position 103 of sequence
    # Or in some formats:
    #   Start = 100
    #   End = 103
    # Also look for Length, HitCount, Score lines

    # Split on "Motif = " to get each hit block
    hit_sections = re.split(r"Motif\s*=\s*", report)

    for hit in hit_sections[1:]:
        lines = hit.strip().split("\n")

        # Motif name is the first thing on the first line, possibly followed by (accession ...)
        motif_line = lines[0].strip()
        motif_name = motif_line.split("(")[0].strip() if "(" in motif_line else motif_line.split()[0] if motif_line.split() else "unknown"

        # Extract start - handles both "Start = 100" and "Start = position 100 of sequence"
        start_match = re.search(r"Start\s*=\s*(?:position\s+)?(\d+)", hit)
        end_match   = re.search(r"End\s*=\s*(?:position\s+)?(\d+)", hit)

        start_pos = int(start_match.group(1)) if start_match else 0
        end_pos   = int(end_match.group(1)) if end_match else 0

        # Try to get description or accession
        desc = ""
        acc_match = re.search(r"accession\s+(PS\d+)", hit)
        if acc_match:
            desc = acc_match.group(1)

        # Skip summary/header entries that have no real positions
        if start_pos > 0 and end_pos > 0:
            motifs.append({
                "header": rec.id,
                "motif_name": motif_name,
                "start_pos": start_pos,
                "end_pos": end_pos,
                "description": desc
            })

# 10. Build and output JSON
output = {
    "job": {
        "protein_family": protein_family,
        "taxonomic_group": taxonomic_group,
        "max_sequences": max_sequences
    },
    "fasta_dataset": [
        {
            "name": f"NCBI fetch: {protein_family} in {taxonomic_group}",
            "sequences": [
                {"header": rec.id, "sequence": str(rec.seq)}
                for rec in sequences
            ]
        }
    ],
    "sequence_properties": sequence_properties,
    "motifs": motifs,
    "msa": {
        "method": "Clustal Omega",
        "alignment_file": aln_path,
        "guide_tree_file": dnd_path,
        "consensus_sequence": consensus_sequence,
        "statistics": msa_statistics,
        "plotcon_base64": plotcon_base64,
        "prettyplot_base64": prettyplot_base64
    }
}

print(json.dumps(output))
