<?php
// File: export_excel.php

// Đường dẫn python và script
$python = 'python'; 
$script = 'export_excel_report.py';

// Chạy script Python
exec("$python $script", $output, $return_var);

// Kiểm tra lỗi
if ($return_var !== 0) {
    echo "❌ Lỗi chạy Python Script!<br>";
    echo "Output:<br>";
    echo "<pre>";
    print_r($output);
    echo "</pre>";
    exit;
}

// Tìm file Excel được tạo (vì file có timestamp)
$files = glob("bao_cao_doanh_thu_*.xlsx");
if (!$files) {
    die("❌ Không tìm thấy file Excel được tạo.");
}

// Lấy file tạo mới nhất
usort($files, function($a, $b){
    return filemtime($b) - filemtime($a);
});

$excel_file = $files[0];

// Gửi file cho người dùng tải xuống
header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
header("Content-Disposition: attachment; filename=\"" . basename($excel_file) . "\"");
header("Content-Length: " . filesize($excel_file));

readfile($excel_file);
exit;

?>
