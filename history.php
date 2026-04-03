<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once 'db.php';

if (!isset($_SESSION['account_loggedin']) && !isset($_SESSION['is_guest'])) {
    header('Location: index.php');
    exit;
}

$is_loggedin = isset($_SESSION['account_loggedin']);
$owner_col   = $is_loggedin ? 'j.user_id' : 'j.guest_token';
$owner_val   = $is_loggedin ? $_SESSION['user_id'] : ($_SESSION['guest_token'] ?? ($_COOKIE['guest_token'] ?? null));

$search_type  = isset($_GET['search_type']) ? $_GET['search_type'] : '';
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My History — Protein Conservation Tool</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="page-wrap">

<?php require_once 'navbar.php'; ?>

<h1>My Job History</h1>

<?php if ($is_loggedin): ?>
    <p>Showing jobs for <strong><?= htmlspecialchars($_SESSION['username']) ?></strong></p>
<?php else: ?>
    <div class="notice">
        Showing jobs for your guest session. <a href="index.php?logged_out=1&form=register">Register</a> to keep them permanently.
    </div>
<?php endif; ?>

<?php if (!$owner_val): ?>
    <p>No job history found. <a href="home.php">Run a pipeline</a> or <a href="index.php?logged_out=1">login</a>.</p>
    <div class="footer">Protein Conservation Tool &mdash; University of Edinburgh</div>
    </div></body></html>
    <?php exit; ?>
<?php endif; ?>

<h2>Search My Jobs</h2>
<form method="get" style="margin-bottom:16px;">
    <select name="search_type" style="width:auto;display:inline;margin-right:4px;">
        <?php
        $search_options = [
            ''                => '-- Search by --',
            'protein_family'  => 'Protein Family',
            'taxonomic_group' => 'Taxonomic Group',
            'sequence_header' => 'Sequence Accession',
            'motif_name'      => 'Motif Name',
            'mw_greater'      => 'MW Greater Than',
            'mw_less'         => 'MW Less Than',
            'pi_range'        => 'pI Range (e.g. 5.0-8.0)',
        ];
        foreach ($search_options as $val => $label) {
            $sel = ($search_type == $val) ? "selected" : "";
            echo "<option value='$val' $sel>" . htmlspecialchars($label) . "</option>";
        }
        ?>
    </select>
    <input type="text" name="q" value="<?= htmlspecialchars($search_query) ?>" placeholder="Search term..."
           style="width:auto;display:inline;margin-right:4px;">
    <button type="submit">Search</button>
    <?php if ($search_type != ''): ?>
        <a href="history.php" style="margin-left:8px;font-size:12px;">Clear</a>
    <?php endif; ?>
</form>

<?php
if ($search_type != '' && $search_query != '') {
    echo "<h3>Search Results</h3>";

    $results = [];

    if ($search_type == 'protein_family' || $search_type == 'taxonomic_group') {
        $col = ($search_type == 'protein_family') ? 'j.protein_family' : 'j.taxonomic_group';
        $stmt = $con->prepare("SELECT * FROM job j WHERE $owner_col = ? AND $col LIKE ? ORDER BY j.job_id DESC");
        $stmt->execute([$owner_val, "%$search_query%"]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($results)) { echo "<p style='color:#aaa;'>No jobs found.</p>"; }
        else {
            echo "<div class='tbl-wrap'><table>";
            echo "<tr><th>Job</th><th>Protein Family</th><th>Taxonomic Group</th><th>Max Seq</th><th>Created</th><th></th></tr>";
            foreach ($results as $r) {
                echo "<tr><td>#{$r['job_id']}</td><td>" . htmlspecialchars($r['protein_family']) . "</td><td>" . htmlspecialchars($r['taxonomic_group']) . "</td><td>{$r['max_sequences']}</td><td>{$r['created_at']}</td><td><a href='results.php?job_id={$r['job_id']}'>View</a></td></tr>";
            }
            echo "</table></div>";
        }

    } elseif ($search_type == 'sequence_header') {
        $stmt = $con->prepare("SELECT fs.header, fs.length, j.job_id, j.protein_family FROM fasta_sequence fs JOIN fasta_dataset fd ON fs.dataset_id=fd.dataset_id JOIN job j ON fd.job_id=j.job_id WHERE $owner_col=? AND fs.header LIKE ? ORDER BY j.job_id DESC");
        $stmt->execute([$owner_val, "%$search_query%"]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($results)) { echo "<p style='color:#aaa;'>No sequences found.</p>"; }
        else {
            echo "<div class='tbl-wrap'><table><tr><th>Job</th><th>Protein Family</th><th>Accession</th><th>Length</th><th></th></tr>";
            foreach ($results as $r) {
                echo "<tr><td>#{$r['job_id']}</td><td>" . htmlspecialchars($r['protein_family']) . "</td><td>" . htmlspecialchars($r['header']) . "</td><td>{$r['length']}</td><td><a href='results.php?job_id={$r['job_id']}'>View</a></td></tr>";
            }
            echo "</table></div>";
        }

    } elseif ($search_type == 'motif_name') {
        $stmt = $con->prepare("SELECT sm.motif_name, sm.start_pos, sm.end_pos, fs.header, j.job_id, j.protein_family FROM sequence_motif sm JOIN fasta_sequence fs ON sm.sequence_id=fs.sequence_id JOIN fasta_dataset fd ON fs.dataset_id=fd.dataset_id JOIN job j ON fd.job_id=j.job_id WHERE $owner_col=? AND sm.motif_name LIKE ? ORDER BY j.job_id DESC");
        $stmt->execute([$owner_val, "%$search_query%"]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($results)) { echo "<p style='color:#aaa;'>No motifs found.</p>"; }
        else {
            echo "<div class='tbl-wrap'><table><tr><th>Job</th><th>Protein</th><th>Sequence</th><th>Motif</th><th>Start</th><th>End</th><th></th></tr>";
            foreach ($results as $r) {
                echo "<tr><td>#{$r['job_id']}</td><td>" . htmlspecialchars($r['protein_family']) . "</td><td>" . htmlspecialchars($r['header']) . "</td><td>" . htmlspecialchars($r['motif_name']) . "</td><td>{$r['start_pos']}</td><td>{$r['end_pos']}</td><td><a href='results.php?job_id={$r['job_id']}'>View</a></td></tr>";
            }
            echo "</table></div>";
        }

    } elseif ($search_type == 'mw_greater' || $search_type == 'mw_less') {
        $val = (float)$search_query;
        $op = ($search_type == 'mw_greater') ? '>' : '<';
        $ord = ($search_type == 'mw_greater') ? 'DESC' : 'ASC';
        $stmt = $con->prepare("SELECT sp.molecular_weight, sp.isoelectric_point, sp.charge, fs.header, fs.length, j.job_id, j.protein_family FROM sequence_properties sp JOIN fasta_sequence fs ON sp.sequence_id=fs.sequence_id JOIN fasta_dataset fd ON fs.dataset_id=fd.dataset_id JOIN job j ON fd.job_id=j.job_id WHERE $owner_col=? AND sp.molecular_weight $op ? ORDER BY sp.molecular_weight $ord");
        $stmt->execute([$owner_val, $val]);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($results)) { echo "<p style='color:#aaa;'>No sequences found.</p>"; }
        else {
            echo "<div class='tbl-wrap'><table><tr><th>Job</th><th>Protein</th><th>Accession</th><th>Length</th><th>MW</th><th>pI</th><th>Charge</th><th></th></tr>";
            foreach ($results as $r) {
                echo "<tr><td>#{$r['job_id']}</td><td>" . htmlspecialchars($r['protein_family']) . "</td><td>" . htmlspecialchars($r['header']) . "</td><td>{$r['length']}</td><td>{$r['molecular_weight']}</td><td>{$r['isoelectric_point']}</td><td>{$r['charge']}</td><td><a href='results.php?job_id={$r['job_id']}'>View</a></td></tr>";
            }
            echo "</table></div>";
        }

    } elseif ($search_type == 'pi_range') {
        $parts = explode('-', $search_query);
        if (count($parts) == 2) {
            $low = (float)trim($parts[0]); $high = (float)trim($parts[1]);
            $stmt = $con->prepare("SELECT sp.molecular_weight, sp.isoelectric_point, sp.charge, fs.header, fs.length, j.job_id, j.protein_family FROM sequence_properties sp JOIN fasta_sequence fs ON sp.sequence_id=fs.sequence_id JOIN fasta_dataset fd ON fs.dataset_id=fd.dataset_id JOIN job j ON fd.job_id=j.job_id WHERE $owner_col=? AND sp.isoelectric_point BETWEEN ? AND ? ORDER BY sp.isoelectric_point ASC");
            $stmt->execute([$owner_val, $low, $high]);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (empty($results)) { echo "<p style='color:#aaa;'>No sequences in that pI range.</p>"; }
            else {
                echo "<div class='tbl-wrap'><table><tr><th>Job</th><th>Protein</th><th>Accession</th><th>Length</th><th>MW</th><th>pI</th><th>Charge</th><th></th></tr>";
                foreach ($results as $r) {
                    echo "<tr><td>#{$r['job_id']}</td><td>" . htmlspecialchars($r['protein_family']) . "</td><td>" . htmlspecialchars($r['header']) . "</td><td>{$r['length']}</td><td>{$r['molecular_weight']}</td><td>{$r['isoelectric_point']}</td><td>{$r['charge']}</td><td><a href='results.php?job_id={$r['job_id']}'>View</a></td></tr>";
                }
                echo "</table></div>";
            }
        } else { echo "<div class='warn'>Enter a range like <strong>5.0-8.0</strong></div>"; }
    }
}
?>

<h2>All My Jobs</h2>

<?php
$stmt = $con->prepare("SELECT j.*, COUNT(fs.sequence_id) AS seq_count FROM job j LEFT JOIN fasta_dataset fd ON j.job_id=fd.job_id LEFT JOIN fasta_sequence fs ON fd.dataset_id=fs.dataset_id WHERE $owner_col=? GROUP BY j.job_id ORDER BY j.job_id DESC");
$stmt->execute([$owner_val]);
$my_jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($my_jobs)) {
    echo "<p>No jobs yet. <a href='home.php'>Run your first pipeline</a>.</p>";
} else {
    echo "<div class='tbl-wrap'><table>";
    echo "<tr><th>Job</th><th>Protein Family</th><th>Taxonomic Group</th><th>Max Seq</th><th>Found</th><th>Status</th><th>Created</th><th></th></tr>";
    foreach ($my_jobs as $j) {
        $st_cls = ($j['status'] === 'completed') ? 'status-done' : 'status-failed';
        echo "<tr>";
        echo "<td>#{$j['job_id']}</td>";
        echo "<td>" . htmlspecialchars($j['protein_family']) . "</td>";
        echo "<td>" . htmlspecialchars($j['taxonomic_group']) . "</td>";
        echo "<td>{$j['max_sequences']}</td>";
        echo "<td>{$j['seq_count']}</td>";
        echo "<td class='{$st_cls}'>{$j['status']}</td>";
        echo "<td>{$j['created_at']}</td>";
        echo "<td><a href='results.php?job_id={$j['job_id']}'>View</a></td>";
        echo "</tr>";
    }
    echo "</table></div>";
}
?>

<div class="footer">Protein Conservation Tool &mdash; University of Edinburgh</div>
</div>
</body>
</html>
