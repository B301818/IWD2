<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['account_loggedin']) && !isset($_SESSION['is_guest'])) { header('Location: index.php'); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Help — Protein Conservation Tool</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="page-wrap-narrow">

<?php require_once 'navbar.php'; ?>

<h1>Help &amp; Biological Context</h1>

<div class="content-section">
<h2>What does this tool do?</h2>
<p>
    The Protein Conservation Tool allows biologists to investigate how a protein of interest
    has been preserved or changed across a group of organisms. You provide a protein family
    name and a taxonomic group, and the tool automatically retrieves all known sequences of
    that protein from NCBI, aligns them, and runs a suite of analyses to reveal which parts
    of the protein are conserved across species, what functional motifs are present, and what
    the physicochemical character of each sequence is. Results that would normally require
    hours of manual work across multiple separate software packages are delivered in a single
    automated pipeline.
</p>
</div>

<div class="content-section">
<h2>Why is protein conservation important?</h2>
<p>
    Evolution is a powerful filter. When a protein performs an essential biochemical function
    such as catalysing a reaction, transmitting a signal, or maintaining a structural scaffold,
    mutations that disrupt it tend to be harmful and are eliminated from the population over
    time. The result is that functionally critical regions of a protein are preserved,
    sometimes nearly identically, across species separated by hundreds of millions of years
    of evolution. By comparing the same protein across many species, biologists can pinpoint
    these conserved regions without needing any prior experimental knowledge of the protein's
    structure or mechanism. Conserved positions are prime candidates for active sites, binding
    interfaces, and structurally essential residues. Conversely, variable regions suggest
    evolutionary flexibility: sites that have adapted to species-specific physiology or that
    are simply less critical to core function.
</p>
</div>

<div class="content-section">
<h2>What analyses are performed?</h2>

<h3>Multiple Sequence Alignment (Clustal Omega)</h3>
<p>
    Before sequences can be meaningfully compared, they must be aligned so that equivalent
    positions across all sequences are placed in the same column, accounting for insertions
    and deletions that have accumulated over evolution. This tool uses Clustal Omega, the
    gold standard alignment program for large sequence sets. Unlike older tools, Clustal Omega
    uses HMM profile techniques and seeded guide trees, making it both faster and more
    accurate, particularly when your dataset spans distantly related species within a taxonomic
    group. The alignment is the foundation upon which all downstream analyses are built.
</p>

<h3>Conservation Plot (plotcon)</h3>
<p>
    This sliding window graph plots a conservation score along the full length of the aligned
    protein. Peaks indicate stretches of sequence that are highly similar across all species
    in your dataset. For an enzyme, you would expect prominent peaks at the catalytic residues
    and substrate binding pocket. These peaks are the first place a researcher should look
    when designing mutagenesis experiments or predicting functional sites, as they represent
    positions where evolution has been most unforgiving of change.
</p>

<h3>Alignment Visualisation (prettyplot)</h3>
<p>
    This colour coded view of the full alignment maps each amino acid according to its
    biochemical properties including charge, polarity, aromaticity, and size. This lets you
    see not just whether the exact amino acid is conserved, but whether the biochemical
    character of a position is conserved even when the specific residue varies. A position
    occupied by a positively charged residue in every species, whether arginine or lysine,
    is likely playing an electrostatic or structural role regardless of which exact residue
    is present. This kind of property level conservation is often biologically more
    informative than identity alone.
</p>

<h3>Consensus Sequence</h3>
<p>
    The consensus sequence distills the shared evolutionary blueprint of the protein family
    into a single representative sequence. Uppercase letters mark positions that are identical
    or near identical across all species: the most conserved and therefore most likely
    functionally critical residues. Lowercase letters indicate a preferred residue with some
    variation, and an <strong>x</strong> means no clear consensus exists at that position,
    suggesting high variability. The consensus sequence can be used to design degenerate PCR
    primers for cloning from unsequenced species, as a query to search for distant homologues
    in other taxonomic groups, or as input for protein structure prediction tools such as
    AlphaFold.
</p>

<h3>PROSITE Motif Scan (patmatmotifs)</h3>
<p>
    PROSITE is a curated database of biologically significant sequence patterns corresponding
    to known functional sites including enzyme active sites, post translational modification
    sites such as phosphorylation and glycosylation, signal peptides, and binding motifs.
    Scanning your sequences against PROSITE connects them to decades of prior experimental
    characterisation. A motif hit tells you something concrete about likely biochemical
    behaviour even in the absence of any experimental data for that specific species. Motif
    positions are reported so they can be mapped directly onto the alignment and conservation
    plot.
</p>

<h3>Physicochemical Properties (pepstats)</h3>
<p>
    For each sequence, the tool calculates three key properties. Molecular weight reflects
    the size of the protein and is relevant to membrane interactions, cellular localisation,
    and experimental design. The isoelectric point is the pH at which the protein carries
    no net charge, which influences where in the cell the protein is active, how it behaves
    during purification, and how it interacts with other charged molecules. Net charge at
    pH 7 affects solubility, protein interactions, and DNA binding. Comparing these values
    across species can reveal whether the physicochemical character of the protein has been
    conserved alongside its sequence.
</p>
</div>

<div class="content-section">
<h2>How to use this tool</h2>
<ol>
    <li>Navigate to the <a href="home.php">Run Pipeline</a> page from the navigation bar.</li>
    <li>Enter a protein family name in the first field, for example <em>glucose-6-phosphatase</em>
        or <em>lysozyme</em>. This should match NCBI Protein nomenclature as closely as possible
        for best results.</li>
    <li>Enter a taxonomic group in the second field, for example <em>Aves</em>, <em>Mammalia</em>,
        or a genus name such as <em>Gallus</em>. NCBI taxonomy names give the most reliable
        results.</li>
    <li>Set the maximum number of sequences to retrieve. A larger number gives a more
        comprehensive picture of conservation but increases processing time. Between 20 and 50
        sequences is recommended for most analyses.</li>
    <li>Click <strong>Run</strong> and wait for the pipeline to complete. Results are saved
        to your account and can be revisited at any time via the
        <a href="history.php">My History</a> page, where you can also search and filter
        across all your past analyses.</li>
</ol>
</div>

<div class="content-section">
<h2>Interpreting results</h2>
<p>
    The most biologically meaningful conclusions come from combining multiple outputs rather
    than reading each in isolation. A peak in the conservation plot that overlaps with a
    PROSITE motif hit, in a region where prettyplot shows consistent biochemical character
    across all species, represents very strong convergent evidence for a functionally critical
    site. Sequences showing very low identity percentages in the alignment statistics may be
    misannotated entries in NCBI, paralogues rather than true orthologues, or genuinely highly
    diverged family members, all of which are worth investigating further. High gap counts
    suggest a sequence that is unusually long, contains a species specific insertion, or may
    be a partial or low quality database entry. The consensus sequence uppercase regions and
    the conservation plot peaks should broadly agree; if they do not, it is worth checking
    whether the sequence set contains outliers that are skewing the alignment.
</p>
</div>

<div class="content-section">
<h2>Useful external resources</h2>
<ul>
    <li><a href="https://www.ncbi.nlm.nih.gov/protein/" target="_blank">NCBI Protein Database</a> source of all sequences retrieved by this tool</li>
    <li><a href="https://www.uniprot.org/" target="_blank">UniProt</a> comprehensive manually curated protein annotation and function</li>
    <li><a href="https://prosite.expasy.org/" target="_blank">PROSITE</a> the motif database used for functional site scanning</li>
    <li><a href="https://www.ebi.ac.uk/interpro/" target="_blank">InterPro</a> integrated protein domain and family classification</li>
    <li><a href="https://alphafold.ebi.ac.uk/" target="_blank">AlphaFold Protein Structure Database</a> AI predicted 3D structures for millions of proteins</li>
    <li><a href="https://www.rcsb.org/" target="_blank">PDB</a> experimentally determined 3D protein structures</li>
</ul>
</div>

<div class="insight">
    <span class="insight-title">See an example first?</span>
    <p>Visit the <a href="example.php">Example Dataset</a> page to see a complete analysis of glucose-6-phosphatase from Aves.</p>
</div>

<div class="footer">Protein Conservation Tool &mdash; University of Edinburgh</div>
</div>
</body>
</html>
