<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once 'db.php';

if (!isset($_SESSION['account_loggedin']) && !isset($_SESSION['is_guest'])) {
    header('Location: index.php');
    exit;
}

$search_type  = isset($_GET['search_type']) ? $_GET['search_type'] : '';
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Example Dataset — Protein Conservation Tool</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="page-wrap">

<?php require_once 'navbar.php'; ?>

<h1>Example Dataset: Glucose-6-Phosphatase in Aves</h1>

<div class="bio">
    This page shows a pre-processed example dataset to demonstrate all functionalities
    of the tool. The dataset consists of glucose-6-phosphatase protein sequences from
    species within the class Aves (birds), retrieved from
    <a href="https://www.ncbi.nlm.nih.gov/protein/" target="_blank">NCBI Protein</a>.
</div>

<?php
// ── Load example job ──────────────────────────────────────────────────────────
$stmt = $con->prepare("SELECT * FROM job WHERE is_example = 1 LIMIT 1");
$stmt->execute();
$job = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$job) {
    echo "<div class='warn'><strong>Example dataset not loaded yet.</strong><br>";
    echo "Run the pipeline with <em>glucose-6-phosphatase</em> / <em>Aves</em>, then:<br>";
    echo "<code>UPDATE job SET is_example = 1 WHERE job_id = &lt;JOB_ID&gt;;</code></div>";
    echo "<div class='footer'>Protein Conservation Tool</div></div></body></html>";
    exit;
}

$job_id = $job['job_id'];

echo "<h2>Job Details</h2>";
echo "<div class='meta-row'>";
echo "<div class='meta-item'><span>Protein Family</span>"  . htmlspecialchars($job['protein_family'])  . "</div>";
echo "<div class='meta-item'><span>Taxonomic Group</span>" . htmlspecialchars($job['taxonomic_group']) . "</div>";
echo "<div class='meta-item'><span>Max Sequences</span>{$job['max_sequences']}</div>";
echo "<div class='meta-item'><span>Status</span><span class='status-done'>{$job['status']}</span></div>";
echo "<div class='meta-item'><span>Generated</span>{$job['created_at']}</div>";
echo "</div>";

// ── Dataset + dataset_id ──────────────────────────────────────────────────────
$stmt = $con->prepare("SELECT * FROM fasta_dataset WHERE job_id = ?");
$stmt->execute([$job_id]);
$dataset = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$dataset) { echo "<p>No dataset found.</p></div></body></html>"; exit; }
$dataset_id = $dataset['dataset_id'];
?>

<!-- ═══════════════════════════════════════════════════════════════════════════
     QUERY PANEL — open to all users, scoped to the example job
     ═══════════════════════════════════════════════════════════════════════════ -->
<h2>Query This Dataset</h2>
<form method="get" style="margin-bottom:16px;">
    <select name="search_type" style="width:auto;display:inline;margin-right:4px;">
        <?php
        $search_options = [
            ''                => '-- Filter by --',
            'sequence_header' => 'Sequence Accession',
            'motif_name'      => 'Motif Name',
            'mw_greater'      => 'MW Greater Than',
            'mw_less'         => 'MW Less Than',
            'pi_range'        => 'pI Range (e.g. 5.0-8.0)',
            'identity_min'    => 'Identity % ≥',
            'identity_max'    => 'Identity % ≤',
        ];
        foreach ($search_options as $val => $label) {
            $sel = ($search_type == $val) ? 'selected' : '';
            echo "<option value='$val' $sel>" . htmlspecialchars($label) . "</option>";
        }
        ?>
    </select>
    <input type="text" name="q" value="<?= htmlspecialchars($search_query) ?>"
           placeholder="Search term..."
           style="width:auto;display:inline;margin-right:4px;">
    <button type="submit">Search</button>
    <?php if ($search_type !== ''): ?>
        <a href="example.php" style="margin-left:8px;font-size:12px;">Clear</a>
    <?php endif; ?>
</form>

<?php
// ── Search results ────────────────────────────────────────────────────────────
if ($search_type !== '' && $search_query !== '') {
    echo "<h3>Query Results</h3>";

    // ── Sequence accession ────────────────────────────────────────────────────
    if ($search_type === 'sequence_header') {
        $stmt = $con->prepare(
            "SELECT fs.sequence_id, fs.header, fs.length
               FROM fasta_sequence fs
               JOIN fasta_dataset fd ON fs.dataset_id = fd.dataset_id
              WHERE fd.job_id = ? AND fs.header LIKE ?
              ORDER BY fs.sequence_id ASC"
        );
        $stmt->execute([$job_id, "%$search_query%"]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows)) {
            echo "<p style='color:#aaa;'>No sequences matched.</p>";
        } else {
            echo "<div class='tbl-wrap'><table>";
            echo "<tr><th>Accession</th><th>Length</th><th>MW (Da)</th><th>pI</th><th>Charge</th><th>Motifs</th></tr>";
            foreach ($rows as $r) {
                $stmt_p = $con->prepare("SELECT * FROM sequence_properties WHERE sequence_id = ?");
                $stmt_p->execute([$r['sequence_id']]);
                $prop = $stmt_p->fetch(PDO::FETCH_ASSOC);
                $stmt_c = $con->prepare("SELECT COUNT(*) FROM sequence_motif WHERE sequence_id = ?");
                $stmt_c->execute([$r['sequence_id']]);
                $motif_count = $stmt_c->fetchColumn();
                echo "<tr>";
                echo "<td>" . htmlspecialchars($r['header']) . "</td>";
                echo "<td>{$r['length']}</td>";
                echo "<td>" . ($prop ? $prop['molecular_weight']  : '—') . "</td>";
                echo "<td>" . ($prop ? $prop['isoelectric_point'] : '—') . "</td>";
                echo "<td>" . ($prop ? $prop['charge']            : '—') . "</td>";
                echo "<td>{$motif_count}</td>";
                echo "</tr>";
            }
            echo "</table></div>";
        }

    // ── Motif name ────────────────────────────────────────────────────────────
    } elseif ($search_type === 'motif_name') {
        $stmt = $con->prepare(
            "SELECT sm.motif_name, sm.start_pos, sm.end_pos, sm.description, fs.header
               FROM sequence_motif sm
               JOIN fasta_sequence fs ON sm.sequence_id = fs.sequence_id
               JOIN fasta_dataset  fd ON fs.dataset_id  = fd.dataset_id
              WHERE fd.job_id = ? AND sm.motif_name LIKE ?
              ORDER BY fs.header ASC, sm.start_pos ASC"
        );
        $stmt->execute([$job_id, "%$search_query%"]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows)) {
            echo "<p style='color:#aaa;'>No motifs matched.</p>";
        } else {
            echo "<div class='tbl-wrap'><table>";
            echo "<tr><th>Sequence</th><th>Motif</th><th>Start</th><th>End</th><th>Description</th></tr>";
            foreach ($rows as $r) {
                $mn = htmlspecialchars($r['motif_name']);
                echo "<tr>";
                echo "<td>" . htmlspecialchars($r['header']) . "</td>";
                echo "<td><a href='https://prosite.expasy.org/cgi-bin/prosite/nicedoc.pl?{$mn}' target='_blank' class='ps-link'>{$mn}</a></td>";
                echo "<td>{$r['start_pos']}</td><td>{$r['end_pos']}</td>";
                echo "<td>" . htmlspecialchars($r['description']) . "</td>";
                echo "</tr>";
            }
            echo "</table></div>";
        }

    // ── Molecular weight ──────────────────────────────────────────────────────
    } elseif ($search_type === 'mw_greater' || $search_type === 'mw_less') {
        $val = (float)$search_query;
        $op  = ($search_type === 'mw_greater') ? '>' : '<';
        $ord = ($search_type === 'mw_greater') ? 'DESC' : 'ASC';
        $stmt = $con->prepare(
            "SELECT sp.molecular_weight, sp.isoelectric_point, sp.charge,
                    fs.header, fs.length
               FROM sequence_properties sp
               JOIN fasta_sequence fs ON sp.sequence_id = fs.sequence_id
               JOIN fasta_dataset  fd ON fs.dataset_id  = fd.dataset_id
              WHERE fd.job_id = ? AND sp.molecular_weight $op ?
              ORDER BY sp.molecular_weight $ord"
        );
        $stmt->execute([$job_id, $val]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows)) {
            echo "<p style='color:#aaa;'>No sequences matched.</p>";
        } else {
            echo "<div class='tbl-wrap'><table>";
            echo "<tr><th>Accession</th><th>Length</th><th>MW (Da)</th><th>pI</th><th>Charge</th></tr>";
            foreach ($rows as $r) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($r['header']) . "</td>";
                echo "<td>{$r['length']}</td>";
                echo "<td>{$r['molecular_weight']}</td>";
                echo "<td>{$r['isoelectric_point']}</td>";
                echo "<td>{$r['charge']}</td>";
                echo "</tr>";
            }
            echo "</table></div>";
        }

    // ── pI range ──────────────────────────────────────────────────────────────
    } elseif ($search_type === 'pi_range') {
        $parts = explode('-', $search_query, 2);
        if (count($parts) === 2 && is_numeric(trim($parts[0])) && is_numeric(trim($parts[1]))) {
            $low  = (float)trim($parts[0]);
            $high = (float)trim($parts[1]);
            $stmt = $con->prepare(
                "SELECT sp.molecular_weight, sp.isoelectric_point, sp.charge,
                        fs.header, fs.length
                   FROM sequence_properties sp
                   JOIN fasta_sequence fs ON sp.sequence_id = fs.sequence_id
                   JOIN fasta_dataset  fd ON fs.dataset_id  = fd.dataset_id
                  WHERE fd.job_id = ? AND sp.isoelectric_point BETWEEN ? AND ?
                  ORDER BY sp.isoelectric_point ASC"
            );
            $stmt->execute([$job_id, $low, $high]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (empty($rows)) {
                echo "<p style='color:#aaa;'>No sequences in that pI range.</p>";
            } else {
                echo "<div class='tbl-wrap'><table>";
                echo "<tr><th>Accession</th><th>Length</th><th>MW (Da)</th><th>pI</th><th>Charge</th></tr>";
                foreach ($rows as $r) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($r['header']) . "</td>";
                    echo "<td>{$r['length']}</td>";
                    echo "<td>{$r['molecular_weight']}</td>";
                    echo "<td>{$r['isoelectric_point']}</td>";
                    echo "<td>{$r['charge']}</td>";
                    echo "</tr>";
                }
                echo "</table></div>";
            }
        } else {
            echo "<div class='warn'>Enter a range like <strong>5.0-8.0</strong></div>";
        }

    // ── MSA identity % ────────────────────────────────────────────────────────
    } elseif ($search_type === 'identity_min' || $search_type === 'identity_max') {
        $val = (float)$search_query;
        $op  = ($search_type === 'identity_min') ? '>=' : '<=';
        $ord = ($search_type === 'identity_min') ? 'DESC' : 'ASC';
        $stmt = $con->prepare(
            "SELECT ms.sequence_header, ms.identity_pct, ms.gaps
               FROM msa_statistics ms
               JOIN msa           m  ON ms.msa_id    = m.msa_id
               JOIN fasta_dataset fd ON m.dataset_id = fd.dataset_id
              WHERE fd.job_id = ? AND ms.identity_pct $op ?
              ORDER BY ms.identity_pct $ord"
        );
        $stmt->execute([$job_id, $val]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows)) {
            echo "<p style='color:#aaa;'>No alignment rows matched.</p>";
        } else {
            echo "<div class='tbl-wrap'><table>";
            echo "<tr><th>Sequence</th><th>Identity %</th><th>Gaps</th></tr>";
            foreach ($rows as $r) {
                $id_pct = (float)$r['identity_pct'];
                $cls = ($id_pct >= 70) ? 'cg' : (($id_pct >= 40) ? 'ca' : 'cr');
                echo "<tr>";
                echo "<td>" . htmlspecialchars($r['sequence_header']) . "</td>";
                echo "<td class='{$cls}'>{$r['identity_pct']}%</td>";
                echo "<td>{$r['gaps']}</td>";
                echo "</tr>";
            }
            echo "</table></div>";
        }
    }
}
// ── End search results ────────────────────────────────────────────────────────
?>

<!-- ═══════════════════════════════════════════════════════════════════════════
     FULL RESULTS
     ═══════════════════════════════════════════════════════════════════════════ -->

<?php
$stmt = $con->prepare("SELECT * FROM fasta_sequence WHERE dataset_id = ?");
$stmt->execute([$dataset_id]);
$sequences = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h2>Sequences Retrieved (" . count($sequences) . ")</h2>";

foreach ($sequences as $seq) {
    $acc     = htmlspecialchars($seq['header']);
    $acc_url = urlencode($seq['header']);

    echo "<div style='border:1px solid #ccc;padding:10px;margin-bottom:10px;border-radius:3px;'>";
    echo "<strong><a href='https://www.ncbi.nlm.nih.gov/protein/{$acc_url}' target='_blank'>{$acc}</a></strong>";
    echo " | {$seq['length']} aa";
    echo " <a href='https://www.uniprot.org/uniprotkb?query={$acc_url}' target='_blank' class='id-badge'>UniProt</a>";
    echo " <a href='https://www.ebi.ac.uk/interpro/search/sequence/?q={$acc_url}' target='_blank' class='id-badge'>InterPro</a>";
    echo " <a href='https://alphafold.ebi.ac.uk/search/text/{$acc_url}' target='_blank' class='id-badge'>AlphaFold</a>";
    echo "<br>";
    echo "<pre style='max-height:80px;'>" . htmlspecialchars($seq['sequence']) . "</pre>";

    // Properties
    $stmt_p = $con->prepare("SELECT * FROM sequence_properties WHERE sequence_id = ?");
    $stmt_p->execute([$seq['sequence_id']]);
    $prop = $stmt_p->fetch(PDO::FETCH_ASSOC);
    if ($prop) {
        echo "<div class='pep-grid'><div class='pep-card'>";
        echo "<div class='pep-hd'>Physicochemical Properties (pepstats)</div>";
        echo "<div class='pep-row'><span>Molecular Weight</span><span class='pep-val'>{$prop['molecular_weight']} Da</span></div>";
        echo "<div class='pep-row'><span>Isoelectric Point</span><span class='pep-val'>{$prop['isoelectric_point']}</span></div>";
        echo "<div class='pep-row'><span>Charge at pH 7</span><span class='pep-val'>{$prop['charge']}</span></div>";
        echo "</div></div>";
    }

    // Motifs
    $stmt_m = $con->prepare("SELECT * FROM sequence_motif WHERE sequence_id = ?");
    $stmt_m->execute([$seq['sequence_id']]);
    $motifs = $stmt_m->fetchAll(PDO::FETCH_ASSOC);
    if (count($motifs) > 0) {
        echo "<p><strong>PROSITE Motifs</strong> (patmatmotifs):</p>";
        echo "<div class='tbl-wrap'><table>";
        echo "<tr><th>Motif</th><th>Start</th><th>End</th><th>Description</th></tr>";
        foreach ($motifs as $m) {
            $mn = htmlspecialchars($m['motif_name']);
            echo "<tr><td><a href='https://prosite.expasy.org/cgi-bin/prosite/nicedoc.pl?{$mn}' target='_blank' class='ps-link'>{$mn}</a></td><td>{$m['start_pos']}</td><td>{$m['end_pos']}</td><td>" . htmlspecialchars($m['description']) . "</td></tr>";
        }
        echo "</table></div>";
    } else {
        echo "<p style='color:#aaa;font-style:italic;font-size:12px;'>No PROSITE motifs found.</p>";
    }

    echo "</div>";
}

// MSA
$stmt = $con->prepare("SELECT * FROM msa WHERE dataset_id = ?");
$stmt->execute([$dataset_id]);
$msa = $stmt->fetch(PDO::FETCH_ASSOC);

if ($msa) {
    echo "<h2>Multiple Sequence Alignment</h2>";
    echo "<div class='meta-row'><div class='meta-item'><span>Method</span>" . htmlspecialchars($msa['method']) . "</div></div>";

    echo "<h3>Consensus Sequence</h3>";
    echo "<div class='bio'>Generated by EMBOSS <strong>cons</strong> — Uppercase = conserved, lowercase = variable, x = no consensus.</div>";
    echo "<pre>" . htmlspecialchars($msa['consensus_sequence']) . "</pre>";

    $stmt = $con->prepare("SELECT * FROM msa_statistics WHERE msa_id = ?");
    $stmt->execute([$msa['msa_id']]);
    $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (count($stats) > 0) {
        echo "<h3>Alignment Statistics (infoalign)</h3>";
        echo "<div class='tbl-wrap'><table>";
        echo "<tr><th>Sequence</th><th>Identity %</th><th>Gaps</th></tr>";
        foreach ($stats as $s) {
            $id_pct = (float)$s['identity_pct'];
            $cls = ($id_pct >= 70) ? 'cg' : (($id_pct >= 40) ? 'ca' : 'cr');
            echo "<tr><td>" . htmlspecialchars($s['sequence_header']) . "</td><td class='{$cls}'>{$s['identity_pct']}%</td><td>{$s['gaps']}</td></tr>";
        }
        echo "</table></div>";
    }

    if (!empty($msa['plotcon_file'])) {
        echo "<h3>Conservation Plot (plotcon)</h3>";
        echo "<div class='bio'>Sliding-window conservation — peaks indicate highly conserved regions.</div>";
        echo "<img src='data:image/png;base64,{$msa['plotcon_file']}' alt='PlotCon'>";
    }
    if (!empty($msa['prettyplot_file'])) {
        echo "<h3>Alignment Visualisation (prettyplot)</h3>";
        echo "<div class='bio'>Residues coloured by biochemical property to highlight conservation patterns.</div>";
        echo "<img src='data:image/png;base64,{$msa['prettyplot_file']}' alt='PrettyPlot'>";
    }
}
?>

<hr>
<div class="insight">
    <span class="insight-title">Ready to try your own?</span>
    <p>Head to the <a href="home.php">Run Pipeline</a> page and enter any protein family and taxonomic group to generate your own analysis.</p>
</div>

<div class="footer">Protein Conservation Tool &mdash; University of Edinburgh</div>
</div>
</body>
</html>
