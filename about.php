<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['account_loggedin']) && !isset($_SESSION['is_guest'])) { header('Location: index.php'); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>About — Protein Conservation Tool</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="page-wrap-narrow">

<?php require_once 'navbar.php'; ?>

<h1>About This Tool</h1>
<p style="font-size:12px;color:#666;">
    Technical overview for a web developer audience. No code examples — see the
    <a href="https://github.com/YOUR_USERNAME/YOUR_REPO" target="_blank">GitHub repository</a>
    for the full source.
</p>

<div class="content-section">
<h2>Architecture Overview</h2>
<p>
    The application follows a classic three tier web architecture. The presentation tier
    consists of PHP rendered HTML pages served by Apache. The logic tier is a combination
    of PHP handling session management, authentication, and database interaction, and a
    Python pipeline script that performs all bioinformatic analysis. The data tier is a
    MySQL database storing all job inputs, retrieved sequences, analysis outputs, and user
    accounts. The PHP pages and Python pipeline communicate via JSON: when a user submits
    a job, PHP invokes the Python script as a subprocess and reads its JSON output to
    populate the database.
</p>
</div>

<div class="content-section">
<h2>Application Flow</h2>
<p>
    A user arrives at the landing page and either registers for an account or continues as
    a guest. Both authenticated and guest users can submit pipeline jobs, view results, and
    search their history. Guest sessions are tracked via a browser cookie containing a
    randomly generated token. On job submission, PHP passes the user's inputs to the Python
    pipeline, which runs all analysis steps sequentially and returns a structured JSON object.
    PHP parses this object and writes the results into the relational database. The user is
    then redirected to their results page, which reads all data back out of the database and
    renders it as HTML. All jobs are permanently associated with either a user account or a
    guest token, so results persist and are retrievable at any time via the history page.
</p>
</div>

<div class="content-section">
<h2>Pipeline Design</h2>
<p>
    The Python pipeline is invoked server side as a subprocess and handles all bioinformatic
    processing in a single sequential script. It first queries the NCBI Entrez API to retrieve
    protein sequences matching the user's protein family and taxonomic group, fetching them in
    FASTA format. These sequences are written to a temporary directory and passed to Clustal
    Omega for multiple sequence alignment. The resulting alignment is then processed by five
    EMBOSS tools in sequence: cons generates the majority rule consensus sequence, infoalign
    calculates per sequence identity and gap statistics, plotcon produces a sliding window
    conservation plot as a PNG image, prettyplot produces a colour coded alignment visualisation
    as a PNG image, and pepstats calculates physicochemical properties for each individual
    sequence. In parallel, patmatmotifs scans each sequence individually against the PROSITE
    pattern database. All outputs are collected into a single JSON object and printed to
    standard output, where PHP reads and parses them. Binary image outputs from plotcon and
    prettyplot are base64 encoded within the JSON for direct embedding in the database and HTML.
</p>
</div>

<div class="content-section">
<h2>Database Design</h2>
<p>
    The database is structured around the job as the central entity. Each job record captures
    the user inputs and is linked to a fasta_dataset, which in turn links to individual
    fasta_sequence records for each retrieved protein. Downstream analysis results are stored
    in separate tables linked to these sequences: sequence_properties holds the pepstats output
    per sequence, and sequence_motif holds each individual PROSITE hit per sequence. The MSA
    results are stored in a single msa record linked to the dataset, with per sequence alignment
    statistics in msa_statistics. This normalised structure means any result can be queried
    independently, for example filtering all sequences across all jobs by molecular weight or
    isoelectric point range, without duplicating data. Jobs are associated with either a
    registered user via a foreign key to the users table, or a guest session via a token string,
    with one column left null depending on which applies.
</p>
</div>

<div class="content-section">
<h2>Authentication System</h2>
<p>
    The tool supports two modes of access. Registered users authenticate with a username and
    bcrypt hashed password stored in the database. Successful login sets a PHP session variable
    that persists across pages. Guest users are assigned a randomly generated 64 character token
    stored in both a browser cookie and the PHP session. All job ownership checks compare either
    the session user ID or the guest token against the stored value on the job record, ensuring
    users can only access their own data. Guest data persists as long as the cookie remains valid
    but is not tied to an account, so users are encouraged to register to retain their history
    permanently.
</p>
</div>

<div class="content-section">
<h2>Input Validation</h2>
<p>
    Client side validation uses the NCBI Entrez API directly from the browser via the JavaScript
    Fetch API to check that the protein family and taxonomic group entered by the user actually
    return results before the form is submitted. This prevents the pipeline from being invoked
    with queries that would return zero sequences, which would cause downstream alignment tools
    to fail. Server side, PHP validates that all required fields are present and that the maximum
    sequences value is a positive integer within an acceptable range. The pipeline itself also
    handles the case where fewer than two sequences are returned, as alignment requires a minimum
    of two sequences to be meaningful.
</p>
</div>

<div class="content-section">
<h2>Technologies Used</h2>
<div class="tbl-wrap">
<table>
    <tr><th>Component</th><th>Technology</th></tr>
    <tr><td>Server</td><td>Apache on bioinfmsc8 (University of Edinburgh)</td></tr>
    <tr><td>Back-end</td><td>PHP 8.x with PDO for MySQL</td></tr>
    <tr><td>Database</td><td>MySQL (InnoDB)</td></tr>
    <tr><td>Pipeline</td><td>Python 3 with BioPython (Entrez, SeqIO)</td></tr>
    <tr><td>Sequence retrieval</td><td>NCBI Entrez API (esearch, efetch)</td></tr>
    <tr><td>Alignment</td><td>Clustal Omega</td></tr>
    <tr><td>Analysis tools</td><td>EMBOSS (cons, infoalign, plotcon, prettyplot, pepstats, patmatmotifs)</td></tr>
    <tr><td>Client-side validation</td><td>JavaScript (Fetch API against NCBI)</td></tr>
    <tr><td>Version control</td><td>Git / GitHub</td></tr>
</table>
</div>
</div>

<div class="content-section">
<h2>Known Limitations</h2>
<ul>
    <li>Pipeline execution time scales with the number of sequences requested and the length
        of those sequences. For large datasets with 50 or more long sequences the alignment
        and prettyplot steps can be slow, and the browser connection may time out on the
        university server before results are returned. Resubmitting the job or reducing the
        maximum sequence count usually resolves this.</li>
    <li>Sequence retrieval depends entirely on NCBI Entrez availability. If the NCBI API is
        temporarily unreachable from the university server, the pipeline will fail at the fetch
        step. This is an external dependency outside the control of the application.</li>
    <li>The NCBI search uses the protein family name and taxonomic group exactly as entered,
        so poorly formed or ambiguous queries may return irrelevant sequences such as partial
        sequences, predicted sequences of low quality, or sequences from related but distinct
        protein families. Users should inspect the alignment statistics table for sequences
        with unusually low identity or very high gap counts, as these may indicate contaminating
        entries.</li>
    <li>Guest session data is tied to a browser cookie and will be lost if the cookie is cleared
        or expires, or if the user switches browser or device. Registering for an account is the
        only way to guarantee permanent access to past results.</li>
    <li>Not all protein families have characterised PROSITE patterns. For some proteins, such
        as glucose-6-phosphatase in Aves, the patmatmotifs scan will return no motif hits. This
        does not indicate a problem with the analysis; it simply reflects that no matching pattern
        exists in the current PROSITE database for those sequences. In these cases conservation
        information should be interpreted through the alignment statistics, conservation plot,
        and consensus sequence alone.</li>
</ul>
</div>

<div class="footer">Protein Conservation Tool &mdash; University of Edinburgh</div>
</div>
</body>
</html>
