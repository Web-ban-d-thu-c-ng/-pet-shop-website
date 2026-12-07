<?php

require_once '../cau_hinh/ham_chung.php';
require_once '../cau_hinh/ket_noi.php';

$stmt = $ket_noi->query("
SELECT

k.ma_kho,
k.so_luong_ton,

sp.Ten_San_Pham

FROM KHO k

JOIN SAN_PHAM sp
ON sp.Ma_San_Pham =
k.ma_san_pham

ORDER BY
sp.Ten_San_Pham
");

$danh_sach = $stmt->fetchAll();

?>

<!DOCTYPE html>

<html>

<head>

<link rel="stylesheet"
href="../css/admin.css">

</head>

<body>

<h2>Quản lý Kho</h2>

<table>

<tr>

<th>Sản phẩm</th>

<th>Tồn kho</th>

<th>Trạng thái</th>

<th>Thao tác</th>

</tr>

<?php foreach($danh_sach as $dong): ?>

<tr>

<td>

<?= htmlspecialchars(
$dong['Ten_San_Pham']
) ?>

</td>

<td>

<?= $dong['so_luong_ton'] ?>

</td>

<td>

<?php

if($dong['so_luong_ton'] == 0)
{
    echo "Hết hàng";
}
elseif($dong['so_luong_ton'] < 10)
{
    echo "Sắp hết";
}
else
{
    echo "Còn hàng";
}

?>

</td>

<td>

<a href="nhap_kho.php?id=<?= $dong['ma_kho'] ?>">
Nhập
</a>

|

<a href="xuat_kho.php?id=<?= $dong['ma_kho'] ?>">
Xuất
</a>

</td>

</tr>

<?php endforeach; ?>

</table>

</body>

</html>