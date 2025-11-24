<?php
include 'config.php';

$nama = $_POST['nama'];
$harga = $_POST['harga'];

// Upload file
$target_dir = "img/";
$target_file = $target_dir . basename($_FILES["gambar"]["name"]);

if (move_uploaded_file($_FILES["gambar"]["tmp_name"], $target_file)) {
    $gambar = $_FILES["gambar"]["name"];
    mysqli_query($conn, "INSERT INTO menu (nama, harga, gambar) VALUES ('$nama', '$harga', '$gambar')");
    echo "✔ Menu berhasil ditambahkan";
} else {
    echo "✖ Gagal upload gambar";
}
