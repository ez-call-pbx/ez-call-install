<?php

/**
 * Class AudioController
 * Esta classe é responsável por manipular os arquivos de audio do asterisk.
 * Faz parte do projeto api-ezcall, que é uma API para gerenciar chamadas telefônicas.
 */
class AudioController
{
  //caminho dos arquivos de audio
  var $audioPath = '/var/spool/asterisk/monitor';

  /**
   * Converte um uniqueid para data
   */
  public function uniqueidToDate($uniqueid = null, $format = 'Y-m-d H:i:s')
  {
    $date       = new \DateTime();
    $date->setTimestamp($uniqueid);
    return $date->format($format);
  }


  /**
   * Converte Gsm File
   */
  public function convertGsmFile($filePath)
  {
    $filepath = $filePath->file;
    //verificar se o arquivo .wav existe
    $wavFile = str_replace(".gsm", ".wav", $filepath);
    if (file_exists($wavFile)) {
      return $wavFile;
    }

    try {
      // shell_exec("sox $filepath $newFile");
      shell_exec("sox $filepath -r 44100 -c 2 -b 16 $wavFile");
    } catch (Exception $e) {
      throw new Exception("Error converting file");
    }
    //tempo aprox. para criar o arquivo
    sleep(3);
    return $wavFile;
  }

  /**
   * Busca um arquivo pelo seu nome (Nome padrao do asterisk, deve conter um uniqueid ou linkedid)
   */
  public function findFileByName($uniqueid_or_linkedid, $ext = "gsm")
  {
    $uniquePath = $this->uniqueidToDate($uniqueid_or_linkedid, 'Y/m/d');
    $fullPath   = $this->audioPath . "/" . $uniquePath . "/";
    if (!is_dir($fullPath)) {
      return (object) [
        'isFile' => false,
        'isDir' => false
      ];
    }
    $files = glob($fullPath . "*$uniqueid_or_linkedid.$ext");
    $filepath = $files[0] ?? false;
    return (object) [
      'isFile' => $filepath ? true : false,
      'file'  => $filepath,
      'isDir' => true
    ];
  }

  public function findFileFromQueue($uniqueid)
  {
    //converte uniqueid no formato de diretorios
    $uniquePath = $this->uniqueidToDate($uniqueid, 'Y/m/d');
    $fullPath   = $this->audioPath . "/" . $uniquePath . "/";
    //verifica se o diretorio existe
    if (!is_dir($fullPath)) {
      return false;
    }
    $files = glob($fullPath . "*$uniqueid.*");
    if (!count($files)) return false;
    $lastFile = null;
    //separando e padronizando os arquivos:

    $wavFromQueue = null;
    $wavNotFromQueue = null;
    $gsmFromQueue = null;
    $gsmNotFromQueue = null;

    foreach ($files as $file) {
      $fileName = basename($file);
      $fromQueue = strpos($fileName, 'q-') !== false;
      $ext = pathinfo($file, PATHINFO_EXTENSION);
      $fileInfo = array(
        'uniqueid' => $uniqueid,
        'name' => $fileName,
        'ext' => $ext,
        'file' => $file,
        'fromQueue' => $fromQueue
      );
      // Categoriza os arquivos por tipo e origem
      // Categoriza os arquivos por tipo e origem
      if ($fromQueue) {
        // PRIORIDADE PRINCIPAL: arquivos da fila
        if ($ext === 'wav') {
          $wavFromQueue = $fileInfo;
        } elseif ($ext === 'gsm') {
          $gsmFromQueue = $fileInfo;
        }
      } else {
        // PRIORIDADE SECUNDÁRIA: arquivos que não são da fila
        if ($ext === 'wav') {
          $wavNotFromQueue = $fileInfo;
        } elseif ($ext === 'gsm') {
          $gsmNotFromQueue = $fileInfo;
        }
      }
    }

    // PRIORIDADE PRINCIPAL: $fromQueue (com sub-preferência wav > gsm)
    if ($wavFromQueue) {
      return (object) $wavFromQueue; // wav da fila - maior prioridade
    }
    if ($gsmFromQueue) {
      return (object) $gsmFromQueue; // gsm da fila - segunda prioridade
    }

    // PRIORIDADE SECUNDÁRIA: !$fromQueue (com sub-preferência wav > gsm)
    if ($wavNotFromQueue) {
      return (object) $wavNotFromQueue; // wav não da fila - terceira prioridade
    }
    if ($gsmNotFromQueue) {
      return (object) $gsmNotFromQueue; // gsm não da fila - menor prioridade
    }



    return $lastFile;
  }

  /**
   * Get the file path of the audio file
   */
  public function getFilePath($uniqueid)
  {
    //1. Verifica se o arquivo ja foi convertido
    $filePath = $this->findFileByName($uniqueid, 'wav');
    if (!$filePath->isDir) {
      throw new \Exception("Directory not found");
    }
    if ($filePath->isFile) {
      return $filePath->file;
    }

    //2. Verifica se o arquivo original existe
    $filePath = $this->findFileByName($uniqueid, 'gsm');
    //3. Ignorar o erro isDir pois foi verificado anteriormente
    if (!$filePath->isFile) {
      throw new \Exception("File not found");
    }

    //retorna o caminho do arquivo original
    return $filePath->file;
  }

  /**
   * Get the file path of the audio file

  public function convertRecord($file_id)
  {
    $file = explode("|", $file_id);

    $uniqueid = $file[0];
    $linkedid = $file[1];

    try {
      //1 - verificar se arquivos ja existem, antes de converte-los
      $filePath = $this->findFileByName($uniqueid, 'wav');
      if ($filePath->isFile) {
        return $this->withJson(['success' => true, 'file_id' => $uniqueid, 'exist' => true]);
      }
      $filePath = $this->findFileByName($linkedid, 'wav');
      if ($filePath->isFile) {
        return $this->withJson(['success' => true, 'file_id' => $linkedid, 'exist' => true]);
      }

      //2 - buscar o arquivo GSM do uniqueid

      $filePath = $this->findFileByName($uniqueid, 'gsm');
      if ($filePath->isFile) {
        //converter gsm deste arquivo
        $this->convertGsmFile($filePath);
        return $this->withJson(['success' => true, 'file_id' => $uniqueid, 'exist' => false]);
      }

      //3 - buscar o arquivo GSM do linkedid
      $filePath = $this->findFileByName($linkedid, 'gsm');
      if ($filePath->isFile) {
        //converter gsm deste arquivo
        $this->convertGsmFile($filePath);
        return $this->withJson(['success' => true, 'file_id' => $linkedid, 'exist' => false]);
      }
    } catch (\Throwable $th) {
      return $this->withJson(['success' => false, 'message' => $th->getMessage()], 422);
    }
    return $this->withJson(['success' => false, 'message' => "Nenhum arquivo encontrado para conversão."], 422);
  }
   */

  public function convertRecord($file_id)
  {

    $file = explode("|", $file_id);

    $uniqueid = $file[0];
    $linkedid = $file[1];
    $result = $this->findFileFromQueue($uniqueid);
    if ($result) {
      if ($result->ext === 'gsm') {
        // echo "[UNIQUEID] - tenho que converter o arquivo: " . $result->file;
        $this->convertGsmFile($result);
        return $this->withJson(['success' => true, 'file_id' => $uniqueid, 'exist' => false]);
      } else {
        // echo "[UNIQUEID] - arquivo ja convertido: " . $result->file;
        return $this->withJson(['success' => true, 'file_id' => $uniqueid, 'exist' => true]);
      }
    }
    $result = $this->findFileFromQueue($linkedid);
    if ($result) {
      if ($result->ext === 'gsm') {
        //converte e download
        $this->convertGsmFile($result);
        return $this->withJson(['success' => true, 'file_id' => $linkedid, 'exist' => false]);
      } else {
        //arquivo ja convertido
        return $this->withJson(['success' => true, 'file_id' => $linkedid, 'exist' => true]);
      }
    }
  }

  /**
   * Load the audio file
   */
  public function loadRecord($uniqueid)
  {

    try {
      // $file = $this->getFilePath($uniqueid);
      $result = $this->findFileFromQueue($uniqueid);
      $file = $result->file;
    } catch (\Exception $e) {
      return $this->withJson(['error' => $e->getMessage()], 404);
    }

    if (!file_exists($file)) {
      header("HTTP/1.1 404 Not Found");
      exit;
    }

    $filesize = filesize($file);
    $offset = 0;
    $length = $filesize;

    if (isset($_SERVER['HTTP_RANGE'])) {
      $range = $_SERVER['HTTP_RANGE'];
      $range = str_replace('bytes=', '', $range);
      $range = explode('-', $range);

      if ($range[0] !== '') {
        $offset = intval($range[0]);
      }
      if ($range[1] !== '') {
        $length = intval($range[1]) - $offset + 1;
      } else {
        $length = $filesize - $offset;
      }

      header('HTTP/1.1 206 Partial Content');
      header("Content-Range: bytes $offset-" . ($offset + $length - 1) . "/$filesize");
    }

    header('Content-Description: File Transfer');
    header('Content-Type: audio/wav');
    header('Content-Disposition: inline; filename="' . basename($file) . '"');
    header('Content-Transfer-Encoding: binary');
    header('Accept-Ranges: bytes');
    header('Content-Length: ' . $length);

    $fp = fopen($file, 'rb');
    fseek($fp, $offset);
    $buffer = fread($fp, $length);
    fclose($fp);

    echo $buffer;
    exit;
  }


  public function downloadConverted($file_id)
  {
    $file = explode("|", $file_id);

    $uniqueid = $file[0];
    $linkedid = $file[1];
    $result = $this->findFileFromQueue($uniqueid);
    if ($result) {
      if ($result->ext === 'gsm') {
        // echo "[UNIQUEID] - tenho que converter o arquivo: " . $result->file;
        $wavFile = $this->convertGsmFile($result);
        return $this->downloadFile($wavFile);
      } else {
        // echo "[UNIQUEID] - arquivo ja convertido: " . $result->file;
        return $this->downloadFile($result->file);
      }
    }
    $result = $this->findFileFromQueue($linkedid);
    if ($result) {
      if ($result->ext === 'gsm') {
        //converte e download
        $wavFile = $this->convertGsmFile($result);
        return $this->downloadFile($wavFile);
      } else {
        //arquivo ja convertido
        return $this->downloadFile($result->file);
      }
    }
  }

  /**
   * Download the audio file
   */
  public function downloadRecord($file_id)
  {


    $file = explode("|", $file_id);

    $uniqueid = $file[0];
    $linkedid = $file[1];


    try {
      //1 - verificar se arquivos ja existem, antes de converte-los
      $filePath = $this->findFileByName($uniqueid, 'wav');
      if ($filePath->isFile) {
        return $this->downloadFile($filePath->file);
      }
      $filePath = $this->findFileByName($linkedid, 'wav');
      if ($filePath->isFile) {
        return $this->downloadFile($filePath->file);
      }

      //2 - buscar o arquivo GSM do uniqueid

      $filePath = $this->findFileByName($uniqueid, 'gsm');
      if ($filePath->isFile) {
        //converter gsm deste arquivo
        $wavFile = $this->convertGsmFile($filePath);
        return $this->downloadFile($wavFile);
      }

      //3 - buscar o arquivo GSM do linkedid
      $filePath = $this->findFileByName($linkedid, 'gsm');
      if ($filePath->isFile) {
        //converter gsm deste arquivo
        $wavFile = $this->convertGsmFile($filePath);
        return $this->downloadFile($wavFile);
      }
    } catch (\Throwable $th) {
      return $this->withJson(['success' => false, 'message' => $th->getMessage()], 422);
    }
    return $this->withJson(['success' => false, 'message' => 'Arquivo não encontrado'], 422);
  }

  protected function downloadFile($filepath)
  {
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="'
      . basename($filepath) . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($filepath));

    // Flush system output buffer
    flush();
    readfile($filepath);
  }
  /**
   * Check if the application is in production mode
   */
  public function withJson($data, $status = 200)
  {
    header('Content-Type: application/json');
    http_response_code($status);
    echo json_encode($data);
    exit;
  }
}
