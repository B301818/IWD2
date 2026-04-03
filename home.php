<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['account_loggedin']) && !isset($_SESSION['is_guest'])) {
    header('Location: index.php');
    exit;
}

$is_guest    = isset($_SESSION['is_guest']) && $_SESSION['is_guest'];
$is_loggedin = isset($_SESSION['account_loggedin']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Home — Protein Conservation Tool</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="page-wrap-narrow">

<?php require_once 'navbar.php'; ?>

<?php if ($is_guest && !$is_loggedin): ?>
<div class="notice">
    <strong>Guest mode</strong> — results saved to your browser cookie for 30 days.
    <a href="index.php?logged_out=1&form=register">Register</a> to keep them permanently.
</div>
<?php endif; ?>

<h1>Protein Sequence Conservation Tool</h1>

<img src="https://structuralbioinformatician.wordpress.com/wp-content/uploads/2013/03/1ece.gif"
     alt="Rotating protein structure"
     style="display:block;margin:16px auto;max-width:200px;border:none;">

<p style="font-size:13px;margin-bottom:16px;">
    Retrieve protein sequences from NCBI by family and taxonomic group, then run a full
    conservation analysis pipeline including alignment, conservation plots and motif scanning.
</p>

<h3>How to run</h3>
<ol>
    <li>Enter a <strong>protein family</strong> — e.g. <em>lysozyme</em>, <em>glucose-6-phosphatase</em>, <em>MAPK</em></li>
    <li>Enter a <strong>taxonomic group</strong> — e.g. <em>Aves</em>, <em>Mammalia</em>, <em>bacteria</em></li>
    <li>Choose how many sequences to retrieve</li>
    <li>Tick which outputs you want on the results page</li>
    <li>Click <strong>Run Analysis</strong> — inputs are validated against NCBI before submitting</li>
</ol>

<p class="tip">
    Tip: use specific protein names (e.g. <em>cyclin-dependent kinase 2</em>) rather than
    broad terms (e.g. <em>kinase</em>) for better-aligned sequences and more meaningful results.
</p>

<hr>

<form id="analysis-form" action="run.php" method="POST">

    <label class="form-label" for="protein">Protein family:</label>
    <input type="text" id="protein" name="protein"
           placeholder="e.g. glucose-6-phosphatase" required minlength="3">

    <label class="form-label" for="taxon">Taxonomic group:</label>
    <input type="text" id="taxon" name="taxon"
           placeholder="e.g. Aves" required>

    <label class="form-label" for="max_seq">Max sequences to retrieve:</label>
    <select id="max_seq" name="max_seq">
        <option value="5">5 — fast, good for testing</option>
        <option value="10">10 — recommended for quick analysis</option>
        <option value="25" selected>25 — recommended for full analysis</option>
        <option value="50">50 — broad coverage, slower pipeline</option>
    </select>

    <fieldset>
        <legend>Select outputs to display on results page</legend>

        <label class="cb">
            <input type="checkbox" name="outputs[]" value="pretty_plot" checked>
            <strong>Pretty plot</strong> — colour-coded alignment image (EMBOSS prettyplot)
        </label>
        <label class="cb">
            <input type="checkbox" name="outputs[]" value="plotcon" checked>
            <strong>Plotcon</strong> — sliding-window conservation graph (EMBOSS plotcon)
        </label>
        <label class="cb">
            <input type="checkbox" name="outputs[]" value="fasta_files" checked>
            <strong>FASTA sequences</strong> — raw sequences downloaded from NCBI
        </label>
        <label class="cb">
            <input type="checkbox" name="outputs[]" value="msa" checked>
            <strong>Multiple sequence alignment</strong> — Clustal Omega .aln file
            + infoalign statistics table
        </label>
        <label class="cb">
            <input type="checkbox" name="outputs[]" value="con" checked>
            <strong>Consensus sequence</strong> — majority-rule consensus (EMBOSS cons)
        </label>

        <div class="auto-note">
            The following run <strong>automatically for every job</strong>:
            <br>&bull; <strong>PROSITE motif scan</strong> — EMBOSS patmatmotifs against local PROSITE database
            <br>&bull; <strong>Physicochemical properties</strong> — EMBOSS pepstats
        </div>
    </fieldset>

    <div id="form-feedback" style="font-size:13px;margin:8px 0 4px;min-height:18px;font-weight:500;"></div>

    <button id="submit-btn" type="submit">Run Analysis</button>

</form>

</div>

<script>
async function checkTaxon(taxon) {
    const url = `https://eutils.ncbi.nlm.nih.gov/entrez/eutils/esearch.fcgi?db=taxonomy&term=${encodeURIComponent(taxon)}&retmode=json`;
    const response = await fetch(url);
    const data = await response.json();
    return parseInt(data.esearchresult.count) > 0;
}

async function checkProtein(protein, taxon) {
    const query = `${protein}[Protein Name] AND ${taxon}[Organism]`;
    const url = `https://eutils.ncbi.nlm.nih.gov/entrez/eutils/esearch.fcgi?db=protein&term=${encodeURIComponent(query)}&retmode=json`;
    const response = await fetch(url);
    const data = await response.json();
    return parseInt(data.esearchresult.count);
}

const form     = document.getElementById("analysis-form");
const btn      = document.getElementById("submit-btn");
const feedback = document.getElementById("form-feedback");

form.addEventListener("submit", async function(e) {
    e.preventDefault();
    const protein = document.getElementById("protein").value.trim();
    const taxon   = document.getElementById("taxon").value.trim();

    feedback.textContent = "Checking inputs against NCBI...";
    feedback.style.color = "orange";
    btn.disabled = true;
    btn.textContent = "Checking...";

    try {
        const taxonValid = await checkTaxon(taxon);
        if (!taxonValid) {
            feedback.textContent = `"${taxon}" was not found in NCBI Taxonomy. Check spelling.`;
            feedback.style.color = "red";
            btn.disabled = false; btn.textContent = "Run Analysis"; return;
        }
        const count = await checkProtein(protein, taxon);
        if (count === 0) {
            feedback.textContent = `No "${protein}" proteins found in "${taxon}". Try broader terms.`;
            feedback.style.color = "red";
            btn.disabled = false; btn.textContent = "Run Analysis"; return;
        }
        const maxSeq = document.getElementById("max_seq").value;
        const confirmed = window.confirm(
            `Ready to run analysis:\n\nProtein family:  ${protein}\nTaxonomic group: ${taxon}\nMax sequences:   ${maxSeq}\n\nFound ${count.toLocaleString()} matching sequences in NCBI. Proceed?`
        );
        if (!confirmed) {
            feedback.textContent = "Analysis cancelled.";
            feedback.style.color = "grey";
            btn.disabled = false; btn.textContent = "Run Analysis"; return;
        }
        feedback.textContent = `Found ${count.toLocaleString()} sequences. Submitting pipeline...`;
        feedback.style.color = "green";
        btn.textContent = "Running...";
        btn.style.background = "#888";
        setTimeout(function() { form.submit(); }, 800);
    } catch (error) {
        feedback.textContent = "Could not reach NCBI API. Check your connection and try again.";
        feedback.style.color = "red";
        btn.disabled = false; btn.textContent = "Run Analysis";
    }
});
</script>

</body>
</html>
