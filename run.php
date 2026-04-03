<?php
// run.php — executes the pipeline, inserts results into DB, redirects to results page
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once 'db.php';

// Must be logged in or guest
if (!isset($_SESSION['account_loggedin']) && !isset($_SESSION['is_guest'])) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: home.php');
    exit;
}

$protein_family  = trim($_POST['protein'] ?? '');
$taxonomic_group = trim($_POST['taxon'] ?? '');
$max_seq         = (int)($_POST['max_seq'] ?? 10);
$outputs         = $_POST['outputs'] ?? [];

if ($protein_family === '' || $taxonomic_group === '') {
    echo "<p>Error: protein family and taxonomic group are required.</p>";
    echo "<p><a href='home.php'>Go back</a></p>";
    exit;
}

// Run the pipeline
$cmd = "python3 pipeline_all_json.py "
     . escapeshellarg($protein_family) . " "
     . escapeshellarg($taxonomic_group) . " "
     . "$max_seq 2>&1";

$output = [];
exec($cmd, $output);
$json_str = implode("\n", $output);
$data = json_decode($json_str, true);

if (!$data) {
    echo "<p>Error decoding JSON from pipeline:</p><pre>" . htmlspecialchars($json_str) . "</pre>";
    echo "<p><a href='home.php'>Go back</a></p>";
    exit;
}

if (isset($data['error'])) {
    echo "<p>Pipeline error: " . htmlspecialchars($data['error']) . "</p>";
    echo "<p><a href='home.php'>Go back</a></p>";
    exit;
}

// Determine user_id or guest_token
$user_id     = $_SESSION['user_id'] ?? null;
$guest_token = $_SESSION['guest_token'] ?? ($_COOKIE['guest_token'] ?? null);
if ($user_id) {
    $guest_token = null;  // logged-in users don't use guest_token
}

// Insert job
$stmt = $con->prepare("INSERT INTO job (user_id, guest_token, protein_family, taxonomic_group, max_sequences, status) VALUES (?,?,?,?,?,?)");
$stmt->execute([$user_id, $guest_token, $data['job']['protein_family'], $data['job']['taxonomic_group'], $data['job']['max_sequences'], 'completed']);
$job_id = $con->lastInsertId();

// Insert dataset
$dataset = $data['fasta_dataset'][0];
$stmt = $con->prepare("INSERT INTO fasta_dataset (job_id, name) VALUES (?,?)");
$stmt->execute([$job_id, $dataset['name']]);
$dataset_id = $con->lastInsertId();

// Insert sequences, properties, motifs
foreach ($dataset['sequences'] as $seq) {
    $len = strlen($seq['sequence']);
    $stmt = $con->prepare("INSERT INTO fasta_sequence (dataset_id, header, sequence, length) VALUES (?,?,?,?)");
    $stmt->execute([$dataset_id, $seq['header'], $seq['sequence'], $len]);
    $seq_id = $con->lastInsertId();

    foreach ($data['sequence_properties'] as $prop) {
        if ($prop['header'] == $seq['header']) {
            $stmt = $con->prepare("INSERT INTO sequence_properties (sequence_id, molecular_weight, isoelectric_point, charge) VALUES (?,?,?,?)");
            $stmt->execute([$seq_id, $prop['molecular_weight'], $prop['isoelectric_point'], $prop['charge']]);
        }
    }

    foreach ($data['motifs'] as $motif) {
        if ($motif['header'] == $seq['header']) {
            $stmt = $con->prepare("INSERT INTO sequence_motif (sequence_id, motif_name, start_pos, end_pos, description) VALUES (?,?,?,?,?)");
            $stmt->execute([$seq_id, $motif['motif_name'], $motif['start_pos'], $motif['end_pos'], $motif['description']]);
        }
    }
}

// Insert MSA
$msa = $data['msa'];
$plotcon_b64    = $msa['plotcon_base64'] ?? null;
$prettyplot_b64 = $msa['prettyplot_base64'] ?? null;

$stmt = $con->prepare("INSERT INTO msa (dataset_id, method, alignment_file, guide_tree_file, consensus_sequence, plotcon_file, prettyplot_file) VALUES (?,?,?,?,?,?,?)");
$stmt->execute([$dataset_id, $msa['method'], $msa['alignment_file'], $msa['guide_tree_file'], $msa['consensus_sequence'], $plotcon_b64, $prettyplot_b64]);
$msa_id = $con->lastInsertId();

foreach ($msa['statistics'] as $stat) {
    $stmt = $con->prepare("INSERT INTO msa_statistics (msa_id, sequence_header, identity_pct, gaps) VALUES (?,?,?,?)");
    $stmt->execute([$msa_id, $stat['sequence_header'], $stat['identity_pct'], $stat['gaps']]);
}

// Store selected outputs in session so results.php knows what to show
$_SESSION['selected_outputs'] = $outputs;

// Redirect to results page for this job
header("Location: results.php?job_id=$job_id");
exit;
?>
