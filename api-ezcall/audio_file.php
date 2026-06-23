<?php
ini_set('display_errors', 1);
ini_set('log_errors', 0);
include "./Controller/AudioController.php";

$method = isset($_GET['method']) ? $_GET['method'] : null;
if (!$method) {
  echo json_encode(['error' => 'Method not found']);
  exit;
}

$audio = new AudioController();

if ($method == 'test-audio') {
  $file_id = isset($_GET['file_id']) ? $_GET['file_id'] : null;
  if (!$file_id) {
    echo json_encode(['error' => 'FileId not found']);
    exit;
  }
  $audio->downloadConverted($file_id);
  exit;
}


// Convert audio file
if ($method == 'convert-audio') {
  $file_id = isset($_GET['file_id']) ? $_GET['file_id'] : null;
  if (!$file_id) {
    echo json_encode(['error' => 'FileId not found']);
    exit;
  }
  $audio->convertRecord($file_id);
}

// Load audio file
if ($method == 'load-audio') {
  $file_id = isset($_GET['file_id']) ? $_GET['file_id'] : null;
  if (!$file_id) {
    echo json_encode(['error' => 'FileId not found']);
    exit;
  }

  $audio->loadRecord($file_id);
}

// Download audio file
if ($method == 'download-audio') {
  $file_id = isset($_GET['file_id']) ? $_GET['file_id'] : null;
  if (!$file_id) {
    echo json_encode(['error' => 'FileId not found']);
    exit;
  }
  // $audio->downloadRecord($file_id);
  $audio->downloadConverted($file_id);
}
