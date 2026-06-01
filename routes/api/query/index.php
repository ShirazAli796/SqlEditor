<?php

include(__DIR__ . '/../../../includes.php');
header('Content-Type: application/json');

session_start();

$Write = new Database($_SESSION["DB_HOST"], $_SESSION["DB_USER"], $_SESSION["DB_PASSWORD"], $_SESSION["DB_NAME"]);

$qy = trim($_POST["qy"] ?? '');
$page = max(1, (int) ($_POST["page"] ?? 1));
$pageSize = min(1000, max(1, (int) ($_POST["page_size"] ?? 50)));

try {
    $upperQy = strtoupper($qy);

    $blocked = ["DROP", "TRUNCATE", "ALTER"];
    foreach ($blocked as $cmd) {
        if (strpos($upperQy, $cmd) === 0) {
            throw new Exception("Dangerous query blocked.");
        }
    }

    if (strpos($upperQy, "INSERT") === 0) {
        Response(201, "Success", "Data inserted.");
        return;
    }
    if (strpos($upperQy, "UPDATE") === 0) {
        Response(201, "Success", "Data updated.");
        return;
    }
    if (strpos($upperQy, "DELETE") === 0) {
        Response(201, "Success", "Data deleted.");
        return;
    }

    // COUNT — one row, unbuffered is fine
    $countSql = "SELECT COUNT(*) AS __total FROM ({$qy}) AS __cq";
    $cr = $Write->queryUnbuffered($countSql);
    $countRow = $Write->get($cr);
    $total = (int) ($countRow[0]['__total'] ?? 0);

    // Paginated slice — at most $pageSize rows
    $offset = ($page - 1) * $pageSize;
    $pagedSql = "SELECT * FROM ({$qy}) AS __pq LIMIT {$pageSize} OFFSET {$offset}";
    $pr = $Write->queryUnbuffered($pagedSql);
    $data = $Write->get($pr);

    Response(200, "Success", "", [
        "data" => $data,
        "total" => $total,
        "page" => $page,
        "page_size" => $pageSize,
        "total_pages" => (int) ceil($total / $pageSize),
    ]);

} catch (\Throwable $th) {
    Response(500, "Error", $th->getMessage());
}