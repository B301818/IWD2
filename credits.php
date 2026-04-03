<?php
session_start();
require_once 'db.php';
if (!isset($_SESSION['account_loggedin']) && !isset($_SESSION['is_guest'])) { header('Location: index.php'); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Statement of Credits — Protein Conservation Tool</title>
<link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="page-wrap-narrow">

<?php require_once 'navbar.php'; ?>

<h1>Statement of Credits</h1>

<h2>Books and Learning Resources</h2>
<p>The following books provided the basis for the website and the foundations to put the project together:</p>

<div class="tbl-wrap">
<table>
    <tr><th>Source</th><th>How it was used</th></tr>
    <tr>
        <td>Jon Duckett — <em>PHP &amp; MySQL: Server-Side Web Development</em></td>
        <td>Provided foundational understanding of PHP, MySQL, and server-side web development patterns used throughout the project.</td>
    </tr>
    <tr>
        <td>Jon Duckett — <em>HTML and CSS: Design and Build Websites</em></td>
        <td>Provided foundational understanding of HTML structure and CSS styling used throughout the project.</td>
    </tr>
    <tr>
        <td>Jon Duckett — <em>JavaScript and jQuery: Interactive Front-End Web Development</em></td>
        <td>Provided foundational understanding of JavaScript and client-side interactivity used throughout the project.</td>
    </tr>
    <tr>
        <td>Dr Martin Jones — <em>Python for Biologists</em></td>
        <td>Provided foundational understanding of Python programming in a biological context, informing the design of the analysis pipeline.</td>
    </tr>
    <tr>
        <td>Robin Nixon — <em>Learning PHP, MySQL and JavaScript</em> (O'Reilly)</td>
        <td>Provided foundational understanding of full stack web development, supporting the integration of PHP, MySQL, and JavaScript across the project.</td>
    </tr>
</table>
</div>

<h2>Code Sources</h2>
<p>The following external code sources were used with or without modification:</p>

<div class="tbl-wrap">
<table>
    <tr><th>Source</th><th>What was used</th><th>How it was modified</th></tr>
    <tr>
        <td>Dani Krossing — <a href="https://www.youtube.com/watch?v=gCo6JqGMi30" target="_blank">Login System Tutorial</a></td>
        <td>Source code provided the basis for the login and authentication system in <code>authenticate.php</code> and the guest cookie logic in <code>guest.php</code>.</td>
        <td>Adapted and extended to support dual ownership (registered users and guest tokens), session handling, and integration with the project's database schema.</td>
    </tr>
    <tr>
        <td>Dani Krossing — <a href="https://www.youtube.com/watch?v=m52ljs78S24&amp;list=PL0eyrZgxdwhwwQQZA79OzYwl5ewA7HQih" target="_blank">PHP for Beginners Playlist</a></td>
        <td>Code from this playlist was adopted for the authentication flow and cookie handling in <code>authenticate.php</code> and <code>guest.php</code>.</td>
        <td>Adapted to fit the project's session structure and extended to support guest sessions alongside registered user accounts.</td>
    </tr>
    <tr>
        <td><a href="https://github.com/Walikuperek/Neo-brutalism-CSS" target="_blank">Neo Brutalism CSS (Walikuperek, GitHub)</a></td>
        <td>The CSS variable system, bold 2px solid border style, offset box shadow pattern (4px 4px 0 0), button press effect, and dark header bar convention were adopted from this framework.</td>
        <td>All biological tool components, page layout, navigation, alert boxes, pepstats cards, MSA statistics table, and form styles were rewritten entirely for this project. Only the core visual design conventions were retained.</td>
    </tr>
    <tr>
        <td><a href="https://www.geeksforgeeks.org/php/creating-a-registration-and-login-system-with-php-and-mysql/" target="_blank">GeeksForGeeks — Registration and Login System</a></td>
        <td>Code adopted for the account registration and login system, specifically the form handling and password hashing logic in <code>index.php</code> and <code>authenticate.php</code>.</td>
        <td>Adapted to integrate with the project's database schema and extended to support guest session handling, dual job ownership via user ID or guest token, and session variable structure used across all pages.</td>
    </tr>
    <tr>
        <td><a href="https://codeshack.io/secure-login-system-php-mysql/" target="_blank">CodeShack — Secure Login System</a></td>
        <td>Code adopted for the secure login system, specifically the prepared statement pattern for credential verification and the session initialisation on successful login.</td>
        <td>Adapted and merged with other authentication sources to produce the final login and session management system used in <code>authenticate.php</code>.</td>
    </tr>
    <tr>
        <td><a href="https://www.w3schools.com/php/php_cookies.asp" target="_blank">W3Schools — PHP Cookies</a></td>
        <td>Code adopted for cookie creation and retrieval in the guest session system in <code>guest.php</code>.</td>
        <td>Adapted to generate a 64 character random guest token, store it as a cookie, and use it to persist guest job history across sessions.</td>
    </tr>
    <tr>
        <td><a href="https://www.w3schools.com/jS/js_json.asp" target="_blank">W3Schools — JavaScript JSON</a></td>
        <td>The W3Schools example of a nested JSON object structure with arrays of records provided the basis for designing the pipeline's JSON output format. This structure was adapted to biological data, producing a nested object containing job metadata, a fasta_dataset array of sequence objects each with header and sequence fields, sequence_properties, motifs, and an msa object containing the consensus sequence, alignment statistics, and base64 encoded plot images.</td>
        <td>The structure was redesigned entirely for biological data rather than directly copied. No JavaScript code from this page was used.</td>
    </tr>
</table>
</div>

<h2>AI Tools Used</h2>
<p>The following AI tools were used during development:</p>

<div class="tbl-wrap">
<table>
    <tr><th>AI Tool</th><th>Exactly what it was used for</th></tr>
    <tr>
        <td>Claude (Anthropic)</td>
        <td>Used to debug the Python pipeline script, specifically fixing the patmatmotifs output parser and the pepstats regex patterns for extracting molecular weight, isoelectric point, and charge. Used to aid in the writing of the SQL queries for the history.php search and filter functionality including multi-table joins across fasta_sequence, sequence_properties, sequence_motif, msa_statistics, and job. Used to aid in the  writing of the PHP code for the query panel added to results.php and example.php, covering all seven filter types (sequence accession, motif name, MW greater/less than, pI range, and identity % min/max). Used to assist with writing content for the help.php biological context page and the about.php technical overview page.</td>
    </tr>
</table>
</div>

<h2>Other Acknowledgements</h2>
<p>
    phpMyAdmin was used during development to create and manage the MySQL database on the
    local development environment, which aided in designing and testing the database schema
    before deployment.
</p>

<div class="footer">Protein Conservation Tool &mdash; University of Edinburgh</div>
</div>
</body>
</html>
