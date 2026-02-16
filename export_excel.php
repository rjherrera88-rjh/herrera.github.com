<?php
include "db.php";

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=transactions_report.xls");

echo "Name\tType\tAccount/Product\tAmount\tStatus\tDate\n";

$sql = "
    SELECT * FROM transaction_archive
    UNION ALL
    SELECT * FROM transaction WHERE status!='PENDING'
    ORDER BY created_at DESC
";

$result = $conn->query($sql);

while($row = $result->fetch_assoc()){

    $account = "";

    if(!empty($row['account_number'])){
        $account .= "Acct: ".$row['account_number']." ";
    }

    if(!empty($row['product_number'])){
        $account .= "Product: ".$row['product_number'];
    }

    echo $row['Fullname']."\t";
    echo $row['transaction_type']."\t";
    echo $account."\t";
    echo $row['amount']."\t";
    echo $row['status']."\t";
    echo $row['created_at']."\n";
}
?>
