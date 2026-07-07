<?php
include_once '../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buat_laporan'])) {
    $employee_id = get_user_id();
    $judul = db_escape($_POST['judul']);
    $konten = db_escape($_POST['konten']);
    $tanggal_laporan = date('Y-m-d');

    db_query("INSERT INTO reports (employee_id, title, content, report_date) VALUES ('$employee_id', '$judul', '$konten', '$tanggal_laporan')");
    
    $pesan = "Laporan berhasil dikirim!";
}

include_once '../includes/header.php';
?>

<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800">Buat Laporan</h1>

    <?php if (isset($pesan)): ?>
        <div class="alert alert-success"><?php echo $pesan; ?></div>
    <?php endif; ?>

    <div class="card shadow mb-4">
        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label for="judul" class="form-label">Judul</label>
                    <input type="text" class="form-control" id="judul" name="judul" required>
                </div>
                <div class="mb-3">
                    <label for="konten" class="form-label">Isi Laporan</label>
                    <textarea class="form-control" id="konten" name="konten" rows="5" required></textarea>
                </div>
                <button type="submit" name="buat_laporan" class="btn btn-primary">Kirim Laporan</button>
            </form>
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>

