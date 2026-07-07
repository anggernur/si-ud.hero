<?php
include_once '../includes/bootstrap.php';

$conn = get_db_connection();

// Mendapatkan tahun-tahun unik dari laporan untuk filter dropdown
$hasil_tahun = $conn->query("SELECT DISTINCT YEAR(report_date) as year FROM reports ORDER BY year DESC");
$tahun_list = [];
while ($baris = $hasil_tahun->fetch_assoc()) {
    $tahun_list[] = $baris['year'];
}

$tahun_terpilih = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

$query_laporan = "
    SELECT r.title, r.content, r.report_date, e.name as employee_name
    FROM reports r
    JOIN employees e ON r.employee_id = e.id
";

if (isset($_GET['tahun']) && !empty($_GET['tahun'])) {
    $query_laporan .= " WHERE YEAR(r.report_date) = '$tahun_terpilih'";
}

$query_laporan .= " ORDER BY r.report_date DESC";
$laporan_list = $conn->query($query_laporan);

include_once '../includes/header.php';
?>

<div class="container-fluid">
    <h1 class="h3 mb-4 text-gray-800">Lihat Laporan</h1>

    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <form method="GET" class="form-inline">
                <div class="form-group">
                    <label for="tahun" class="mr-2">Filter berdasarkan Tahun:</label>
                    <select name="tahun" id="tahun" class="form-control">
                        <option value="">Semua Tahun</option>
                        <?php foreach ($tahun_list as $tahun): ?>
                            <option value="<?php echo $tahun; ?>" <?php echo ($tahun_terpilih == $tahun) ? 'selected' : ''; ?>>
                                <?php echo $tahun; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary ml-2">Filter</button>
            </form>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Judul</th>
                            <th>Dikirim Oleh</th>
                            <th>Tanggal Laporan</th>
                            <th>Isi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($laporan_list->num_rows > 0): ?>
                            <?php while ($laporan = $laporan_list->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $laporan['title']; ?></td>
                                    <td><?php echo $laporan['employee_name']; ?></td>
                                    <td><?php echo $laporan['report_date']; ?></td>
                                    <td><?php echo nl2br($laporan['content']); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center">Tidak ada laporan untuk tahun yang dipilih.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>

<?php $conn->close(); ?>

