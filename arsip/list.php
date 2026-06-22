//E:\XAMPP\htdocs\arsip\dashboard.php 
<?php
error_reporting(E_ALL);
ini_set('display_errors', true);

include_once __DIR__ . '/includes/css_header.php';
require_once __DIR__ . '/classes/class.DriveFileManager.php';

$DriveFileManager = new DriveFileManager();

// --- Proses Upload File ---
if (isset($_POST['upload-submit']) && isset($_FILES['uploadFile'])) {
    $fileTmpPath = $_FILES['uploadFile']['tmp_name'];
    $fileName    = $_FILES['uploadFile']['name'];
    $mimeType    = mime_content_type($fileTmpPath);

    // Masukkan ID folder Arsip Kecamatan di sini
    $folderId = "1r9omt3PuoBk2AV_-2wRw0hlh5ytFKOKq";

    $uploadedFile = $DriveFileManager->uploadFile($fileTmpPath, $fileName, $mimeType, $folderId);

    if ($uploadedFile) {
        echo "<div class='alert alert-success'>✅ File berhasil diupload ke folder Arsip Kecamatan: 
              <a href='".$uploadedFile->webViewLink."' target='_blank'>".$uploadedFile->name."</a></div>";
    } else {
        echo "<div class='alert alert-danger'>❌ Gagal upload file ke Google Drive</div>";
    }
}


// --- Ambil daftar file dari Google Drive ---
[
    'nextPageToken' => $nextPageToken,
    'list' => $list,
] = $DriveFileManager->get();

$query_array = [];
foreach ($_GET as $k => $v) {
    if (!is_array($v)) {
        $query_array[] = $k . "='" . $v . "'";
    }
}
$query_string = implode('&', $query_array);
$sort_type = (empty($_GET['sort_type']) || $_GET['sort_type'] == "desc") ? "asc" : "desc";
?>
<body>
    <div class="container-fluid">
        <h2>My Drive Files and Folders</h2>

        <!-- Form Upload File -->
        <div class="container mt-3 mb-3">
            <h4>Upload File ke Google Drive</h4>
            <form action="dashboard.php" method="post" enctype="multipart/form-data">
                <div class="form-group">
                    <input type="file" name="uploadFile" class="form-control" required>
                </div>
                <button type="submit" name="upload-submit" class="btn btn-success mt-2">Upload</button>
            </form>
        </div>
        <hr>

        <!-- Tabel File Google Drive -->
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th><input type="checkbox"></th>
                    <th>
                        <a href="dashboard.php?<?php echo $query_string; ?>&orderBy=name&sort_type=<?php echo $sort_type; ?>">Name</a>
                    </th>
                    <th>Mime Type</th>
                    <th>Permissions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($list)) { ?>
                    <?php foreach ($list as $item) { ?>
                        <tr>
                            <td><input type="checkbox" value="<?php echo $item['id']; ?>"></td>
                            <td>
                                <p><?php echo htmlspecialchars($item['name']); ?></p>
                                <?php if ($item['trashed']) { ?>
                                    <span class="badge badge-danger">Trashed</span>
                                <?php } ?>
                                <a href="<?php echo $item['webViewLink']; ?>" target="_blank" class="badge badge-info">View</a>
                            </td>
                            <td><?php echo $item['mimeType']; ?></td>
                            <td>
                                <?php if (!empty($item['permissions'])) { ?>
                                    <ul>
                                        <?php foreach ($item['permissions'] as $permission) { ?>
                                            <li><?php echo $permission['type'] . " - " . $permission['role']; ?></li>
                                        <?php } ?>
                                    </ul>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                <?php } else { ?>
                    <tr><td colspan="4">No results found.</td></tr>
                <?php } ?>
            </tbody>
        </table>

        <!-- Pagination -->
        <?php if (!empty($nextPageToken)) { ?>
            <ul class="pagination pagination-sm">
                <li class="page-item">
                    <a class="page-link" href="dashboard.php?nextPageToken=<?php echo $nextPageToken; ?>">Next</a>
                </li>
            </ul>
        <?php } ?>
    </div>
</body>
</html>
