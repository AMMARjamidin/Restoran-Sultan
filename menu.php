<?php
include 'config.php';

// Proses tambah menu
if (isset($_POST['submit'])) {
    $nama = $_POST['nama'];
    $harga = $_POST['harga'];

    // Upload file gambar
    $targetDir = "upload/";
    $fileName = basename($_FILES["gambar"]["name"]);
    $targetFile = $targetDir . $fileName;

    if (move_uploaded_file($_FILES["gambar"]["tmp_name"], $targetFile)) {
        $sql = "INSERT INTO menu (nama, harga, gambar) VALUES ('$nama', '$harga', '$fileName')";
        mysqli_query($conn, $sql);
        echo "Menu berhasil ditambahkan!";
    } else {
        echo "Upload gambar gagal!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Kelola Menu</title>
</head>
<body>
    <h2>Tambah Menu</h2>
    <form action="" method="POST" enctype="multipart/form-data">
        Nama Makanan: <input type="text" name="nama" required><br><br>
        Harga: <input type="number" name="harga" required><br><br>
        Gambar: <input type="file" name="gambar" required><br><br>
        <input type="submit" name="submit" value="Tambah">
    </form>

    <hr>

    <h2>Daftar Menu</h2>
    <?php
    $result = mysqli_query($conn, "SELECT * FROM menu");
    while ($row = mysqli_fetch_assoc($result)) {
        echo "<div style='margin-bottom:20px'>";
        echo "<h3>" . $row['nama'] . " - Rp " . number_format($row['harga'], 0, ',', '.') . "</h3>";
        echo "<img src='upload/" . $row['gambar'] . "' width='150'><br>";
        echo "</div>";
    }
    ?>
</body>
</html>
