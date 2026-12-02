<?php
session_start();
if (!isset($_SESSION['admin'])) {
    exit;
}

include 'koneksi.php';

$filename = "backup_db_peminjaman_" . date('Y-m-d_H-i-s') . ".sql";

header('Content-Type: application/octet-stream');
header("Content-Transfer-Encoding: Binary");
header("Content-disposition: attachment; filename=\"".$filename."\"");

$tables = array();
$result = mysqli_query($koneksi, "SHOW TABLES");
while($row = mysqli_fetch_row($result)){
    $tables[] = $row[0];
}

$return = "";
foreach($tables as $table){
    $result = mysqli_query($koneksi, "SELECT * FROM `$table`");
    $num_fields = mysqli_num_fields($result);
    $return .= "DROP TABLE IF EXISTS `$table`;";
    $row2 = mysqli_fetch_row(mysqli_query($koneksi, "SHOW CREATE TABLE `$table`"));
    $return .= "\n\n".$row2[1].";\n\n";
    for ($i = 0; $i < $num_fields; $i++) {
        while($row = mysqli_fetch_row($result)){
            $return .= "INSERT INTO `$table` VALUES(";
            for($j=0; $j<$num_fields; $j++){
                $row[$j] = addslashes($row[$j]);
                $row[$j] = str_replace("\n","\\n",$row[$j]);
                if (isset($row[$j])) { $return .= '"'.$row[$j].'"' ; } else { $return .= '""'; }
                if ($j < ($num_fields-1)) { $return .= ','; }
            }
            $return .= ");\n";
        }
    }
    $return .= "\n\n\n";
}

echo $return;
exit;
?>