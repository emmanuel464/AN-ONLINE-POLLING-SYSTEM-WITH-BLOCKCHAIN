<?php
$targetDir = "../assets/images/";
if (!file_exists($targetDir)) {
    mkdir($targetDir, 0777, true);
}
if (isset($_FILES['picture']) && $_FILES['picture']['error'] == 0) {
    $fileName = uniqid() . '_' . basename($_FILES['picture']['name']);
    $targetFile = $targetDir . $fileName;
    if (move_uploaded_file($_FILES['picture']['tmp_name'], $targetFile)) {
        // Return the relative path to use in the app
        echo json_encode(['success' => true, 'url' => 'assets/images/' . $fileName]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to upload image']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'No file uploaded']);
} 