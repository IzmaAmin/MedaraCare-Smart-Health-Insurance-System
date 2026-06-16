<?php
include("../includes/auth.php");
include("../includes/db.php");
?>

<!DOCTYPE html>
<html>
<head>
    <title>OS Scheduling - Claim Manager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<div class="container mt-4">

<h2>Claim Scheduling (OS Algorithms)</h2>

<a href="dashboard.php" class="btn btn-secondary">Back</a>

<hr>

<!-- Buttons -->
<a href="?algo=fcfs" class="btn btn-primary">FCFS</a>
<a href="?algo=sjf" class="btn btn-success">SJF</a>
<a href="?algo=priority" class="btn btn-warning">Priority</a>
<a href="?algo=rr" class="btn btn-danger">Round Robin</a>

<hr>

<?php

$algo = isset($_GET['algo']) ? $_GET['algo'] : "fcfs";

/* FETCH DATA */
$query = mysqli_query($conn, "SELECT * FROM claims");

$claims = [];

while($row = mysqli_fetch_assoc($query))
{
    $claims[] = $row;
}

/* APPLY ALGORITHMS */

/* FCFS → default order */
if($algo == "fcfs")
{
    // no sorting needed
}

/* SJF → Shortest Job First (use amount) */
if($algo == "sjf")
{
    usort($claims, function($a, $b) {
        return $a['amount'] <=> $b['amount'];
    });
}

/* PRIORITY → Fraud Score */
if($algo == "priority")
{
    usort($claims, function($a, $b) {
        return $b['fraud_score'] <=> $a['fraud_score'];
    });
}

/* ROUND ROBIN (SIMULATION ONLY) */
if($algo == "rr")
{
    echo "<div class='alert alert-info'>
    Round Robin Simulation (Time Quantum = 2)<br>
    Each claim gets equal time slice in cyclic order.
    </div>";
}

?>

<!-- TABLE -->
<table class="table table-bordered mt-3">

<tr>
    <th>ID</th>
    <th>Patient</th>
    <th>Amount</th>
    <th>Fraud Score</th>
    <th>Status</th>
</tr>

<?php foreach($claims as $c) { ?>

<tr>
    <td><?php echo $c['claim_id']; ?></td>
    <td><?php echo $c['patient_name']; ?></td>
    <td><?php echo $c['amount']; ?></td>
    <td><?php echo $c['fraud_score']; ?></td>
    <td><?php echo $c['status']; ?></td>
</tr>

<?php } ?>

</table>

</div>

</body>
</html>