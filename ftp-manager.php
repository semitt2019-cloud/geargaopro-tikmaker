<?php
declare(strict_types=1);

header('Content-Type: text/html; charset=UTF-8');

const FTP_HOST = 'geargaopro.com';
const FTP_PORT = 21;
const FTP_USERNAME = 'geargao';
const FTP_REMOTE_ROOT = '/public_html/';
const LOCAL_ROOT = __DIR__;

$ftpPassword = null;
$ftpConn = null;
$response = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
    $ftpPassword = trim((string)$_POST['password']);
    $action = trim((string)($_POST['action'] ?? ''));
    
    header('Content-Type: application/json; charset=UTF-8');
    
    try {
        $ftpConn = ftp_connect(FTP_HOST, FTP_PORT, 10);
        if (!$ftpConn) {
            echo json_encode(['status' => 'error', 'message' => 'Cannot connect to FTP server']);
            exit;
        }
        
        if (!ftp_login($ftpConn, FTP_USERNAME, $ftpPassword)) {
            echo json_encode(['status' => 'error', 'message' => 'Invalid FTP credentials']);
            ftp_close($ftpConn);
            exit;
        }
        
        ftp_pasv($ftpConn, true);
        
        if ($action === 'list_local') {
            $dir = trim((string)($_POST['dir'] ?? ''));
            $fullPath = realpath(LOCAL_ROOT . DIRECTORY_SEPARATOR . $dir);
            
            if (!$fullPath || strpos($fullPath, LOCAL_ROOT) !== 0) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid directory']);
                exit;
            }
            
            $files = [];
            $entries = scandir($fullPath) ?: [];
            
            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..') continue;
                if ($entry[0] === '.') continue;
                
                $entryPath = $fullPath . DIRECTORY_SEPARATOR . $entry;
                $isDir = is_dir($entryPath);
                $size = $isDir ? 0 : filesize($entryPath);
                $modTime = filemtime($entryPath) ?: time();
                
                $files[] = [
                    'name' => $entry,
                    'is_dir' => $isDir,
                    'size' => $size,
                    'date' => date('Y-m-d H:i', $modTime),
                    'path' => $dir . '/' . $entry,
                ];
            }
            
            usort($files, function($a, $b) {
                if ($a['is_dir'] !== $b['is_dir']) return $b['is_dir'] - $a['is_dir'];
                return strcasecmp($a['name'], $b['name']);
            });
            
            echo json_encode(['status' => 'success', 'files' => $files]);
            ftp_close($ftpConn);
            exit;
        }
        
        if ($action === 'list_remote') {
            $dir = trim((string)($_POST['dir'] ?? ''));
            $remotePath = FTP_REMOTE_ROOT . ltrim($dir, '/');
            
            $files = [];
            $rawList = ftp_rawlist($ftpConn, $remotePath) ?: [];
            
            foreach ($rawList as $line) {
                $parts = preg_split('/\s+/', $line, 9);
                if (count($parts) < 9) continue;
                
                $name = $parts[8];
                if ($name === '.' || $name === '..') continue;
                
                $isDir = $parts[0][0] === 'd';
                $size = (int)$parts[4];
                $modTime = strtotime($parts[5] . ' ' . $parts[6] . ' ' . $parts[7]);
                if (!$modTime) $modTime = time();
                
                $files[] = [
                    'name' => $name,
                    'is_dir' => $isDir,
                    'size' => $size,
                    'date' => date('Y-m-d H:i', $modTime),
                    'path' => $dir . '/' . $name,
                ];
            }
            
            usort($files, function($a, $b) {
                if ($a['is_dir'] !== $b['is_dir']) return $b['is_dir'] - $a['is_dir'];
                return strcasecmp($a['name'], $b['name']);
            });
            
            echo json_encode(['status' => 'success', 'files' => $files]);
            ftp_close($ftpConn);
            exit;
        }
        
        if ($action === 'upload') {
            $localFile = trim((string)($_POST['local_file'] ?? ''));
            $remoteDir = trim((string)($_POST['remote_dir'] ?? ''));
            $fileName = basename($localFile);
            
            $fullLocalPath = realpath(LOCAL_ROOT . DIRECTORY_SEPARATOR . $localFile);
            if (!$fullLocalPath || strpos($fullLocalPath, LOCAL_ROOT) !== 0 || !is_file($fullLocalPath)) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid local file']);
                exit;
            }
            
            $remoteFilePath = FTP_REMOTE_ROOT . ltrim($remoteDir, '/') . '/' . $fileName;
            $handle = fopen($fullLocalPath, 'r');
            
            if (!$handle) {
                echo json_encode(['status' => 'error', 'message' => 'Cannot open local file']);
                ftp_close($ftpConn);
                exit;
            }
            
            if (ftp_fput($ftpConn, $remoteFilePath, $handle, FTP_BINARY)) {
                echo json_encode(['status' => 'success', 'message' => 'Uploaded: ' . $fileName]);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Upload failed']);
            }
            
            fclose($handle);
            ftp_close($ftpConn);
            exit;
        }
        
        if ($action === 'delete_remote') {
            $path = trim((string)($_POST['path'] ?? ''));
            $remotePath = FTP_REMOTE_ROOT . ltrim($path, '/');
            
            if (ftp_delete($ftpConn, $remotePath)) {
                echo json_encode(['status' => 'success', 'message' => 'Deleted']);
            } else {
                if (ftp_rmdir($ftpConn, $remotePath)) {
                    echo json_encode(['status' => 'success', 'message' => 'Folder deleted']);
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'Cannot delete']);
                }
            }
            ftp_close($ftpConn);
            exit;
        }
        
        if ($action === 'mkdir_remote') {
            $name = trim((string)($_POST['name'] ?? ''));
            $dir = trim((string)($_POST['dir'] ?? ''));
            
            if (!preg_match('/^[a-zA-Z0-9_\-\.]+$/', $name)) {
                echo json_encode(['status' => 'error', 'message' => 'Invalid folder name']);
                ftp_close($ftpConn);
                exit;
            }
            
            $remotePath = FTP_REMOTE_ROOT . ltrim($dir, '/') . '/' . $name;
            
            if (ftp_mkdir($ftpConn, $remotePath)) {
                echo json_encode(['status' => 'success', 'message' => 'Folder created']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Cannot create folder']);
            }
            ftp_close($ftpConn);
            exit;
        }
        
        if ($action === 'sync') {
            $localList = [];
            $remoteList = [];
            
            function scanLocalRecursive($path, $prefix = '') {
                $files = [];
                $entries = scandir($path) ?: [];
                foreach ($entries as $entry) {
                    if ($entry === '.' || $entry === '..' || $entry[0] === '.') continue;
                    $entryPath = $path . DIRECTORY_SEPARATOR . $entry;
                    $fullKey = $prefix . $entry;
                    if (is_file($entryPath)) {
                        $files[$fullKey] = ['mtime' => filemtime($entryPath), 'is_dir' => false];
                    } elseif (is_dir($entryPath)) {
                        $files = array_merge($files, scanLocalRecursive($entryPath, $fullKey . '/'));
                    }
                }
                return $files;
            }
            
            function scanRemoteRecursive($conn, $path) {
                $files = [];
                $rawList = ftp_rawlist($conn, $path) ?: [];
                foreach ($rawList as $line) {
                    $parts = preg_split('/\s+/', $line, 9);
                    if (count($parts) < 9) continue;
                    $name = $parts[8];
                    if ($name === '.' || $name === '..') continue;
                    $isDir = $parts[0][0] === 'd';
                    $mtime = strtotime($parts[5] . ' ' . $parts[6] . ' ' . $parts[7]) ?: 0;
                    if ($isDir) {
                        $files = array_merge($files, scanRemoteRecursive($conn, $path . '/' . $name));
                    } else {
                        $files[$name] = ['mtime' => $mtime, 'is_dir' => false];
                    }
                }
                return $files;
            }
            
            $localList = scanLocalRecursive(LOCAL_ROOT);
            $remoteList = scanRemoteRecursive($ftpConn, FTP_REMOTE_ROOT);
            
            $diffs = [];
            foreach ($localList as $file => $data) {
                if (!isset($remoteList[$file]) || $remoteList[$file]['mtime'] < $data['mtime']) {
                    $diffs[] = $file;
                }
            }
            
            echo json_encode(['status' => 'success', 'diffs' => $diffs]);
            ftp_close($ftpConn);
            exit;
        }
        
        if ($action === 'sync_upload') {
            $files = json_decode($_POST['files'] ?? '[]', true) ?: [];
            $uploaded = 0;
            
            foreach ($files as $file) {
                $localPath = realpath(LOCAL_ROOT . DIRECTORY_SEPARATOR . $file);
                if (!$localPath || strpos($localPath, LOCAL_ROOT) !== 0) continue;
                
                $remotePath = FTP_REMOTE_ROOT . ltrim($file, '/');
                $remoteDir = dirname($remotePath);
                
                @ftp_mkdir($ftpConn, $remoteDir);
                
                $handle = fopen($localPath, 'r');
                if ($handle && ftp_fput($ftpConn, $remotePath, $handle, FTP_BINARY)) {
                    $uploaded++;
                }
                if ($handle) fclose($handle);
            }
            
            echo json_encode(['status' => 'success', 'uploaded' => $uploaded]);
            ftp_close($ftpConn);
            exit;
        }
        
        echo json_encode(['status' => 'error', 'message' => 'Unknown action']);
        ftp_close($ftpConn);
        exit;
        
    } catch (Throwable $e) {
        echo json_encode(['status' => 'error', 'message' => 'Error: ' . $e->getMessage()]);
        if ($ftpConn) ftp_close($ftpConn);
        exit;
    }
}

?>
<?php
$pageTitle = 'FTP Manager | GearGaoPro';
$activePage = 'สินค้า';
$pageStyles = <<<'CSS'
        * { box-sizing: border-box; }
        html, body { height: 100%; }
        body {
            margin: 0;
            font-family: 'Segoe UI', 'Courier New', monospace;
            background: #1e1e2e;
            color: #ececf1;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .login-wrapper {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #1e1e2e 0%, #2a2a3e 100%);
        }
        
        .login-box {
            background: #2a2a3e;
            border: 1px solid #45475a;
            border-radius: 12px;
            padding: 40px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.8);
        }
        
        .login-box h1 { margin: 0 0 8px; text-align: center; color: #89dceb; font-size: 2rem; }
        .login-box .subtitle { text-align: center; color: #b4befe; margin-bottom: 32px; font-size: 0.9rem; }
        .login-box label { display: block; margin-top: 18px; font-size: 0.85rem; color: #cdd6f4; font-weight: 500; }
        .login-box input {
            width: 100%;
            padding: 12px;
            margin-top: 6px;
            border: 1px solid #45475a;
            background: #313244;
            color: #ececf1;
            border-radius: 6px;
            font-family: inherit;
            font-size: 0.95rem;
        }
        .login-box input:focus { outline: none; border-color: #89dceb; box-shadow: 0 0 8px rgba(137, 220, 235, 0.3); }
        .login-box .read-only { background: #1e1e2e; cursor: default; opacity: 0.7; }
        .login-box button {
            width: 100%;
            margin-top: 28px;
            padding: 14px;
            background: #89dceb;
            border: none;
            color: #1e1e2e;
            font-weight: 700;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.95rem;
            transition: all 0.3s;
        }
        .login-box button:hover { background: #74c7ec; transform: translateY(-2px); }
        .login-box .message {
            margin-top: 18px;
            padding: 12px;
            border-radius: 6px;
            text-align: center;
            font-size: 0.9rem;
        }
        .login-box .message.error { background: #f38ba8; color: #1e1e2e; }
        .login-box .message.success { background: #a6e3a1; color: #1e1e2e; }
        
        .manager {
            display: none;
            width: 100%;
            height: 100%;
            flex-direction: column;
            background: #1e1e2e;
        }
        
        .manager.active { display: flex; }
        
        .toolbar {
            background: #2a2a3e;
            border-bottom: 1px solid #45475a;
            padding: 12px 16px;
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .toolbar button {
            padding: 8px 14px;
            background: #313244;
            border: 1px solid #45475a;
            color: #89dceb;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.85rem;
            transition: all 0.2s;
        }
        
        .toolbar button:hover { background: #45475a; }
        .toolbar button.active { background: #89dceb; color: #1e1e2e; }
        
        .content {
            display: flex;
            flex: 1;
            overflow: hidden;
            background: #1e1e2e;
            gap: 1px;
        }
        
        .panel {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: #1e1e2e;
            border-right: 1px solid #45475a;
        }
        
        .panel:last-child { border-right: none; }
        
        .panel-header {
            background: #2a2a3e;
            padding: 12px 16px;
            border-bottom: 1px solid #45475a;
            font-weight: 600;
            font-size: 0.9rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .breadcrumb {
            font-size: 0.8rem;
            color: #a6adc8;
            margin-top: 6px;
            word-break: break-all;
        }
        
        .file-list {
            flex: 1;
            overflow-y: auto;
            list-style: none;
            margin: 0;
            padding: 0;
        }
        
        .file-list::-webkit-scrollbar { width: 8px; }
        .file-list::-webkit-scrollbar-track { background: #1e1e2e; }
        .file-list::-webkit-scrollbar-thumb { background: #45475a; border-radius: 4px; }
        .file-list::-webkit-scrollbar-thumb:hover { background: #585b70; }
        
        .file-item {
            padding: 8px 12px;
            border-bottom: 1px solid #313244;
            cursor: pointer;
            user-select: none;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.1s;
            position: relative;
        }
        
        .file-item:hover { background: #2a2a3e; }
        .file-item.selected { background: #313244; color: #89dceb; }
        .file-item.diff { background: rgba(229, 229, 16, 0.1); }
        .file-item.diff::before { content: '●'; position: absolute; left: 4px; color: #e5e516; }
        
        .file-icon { width: 14px; text-align: center; }
        .file-name { flex: 1; font-family: 'Courier New', monospace; font-size: 0.9rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .file-size { font-size: 0.8rem; color: #a6adc8; min-width: 50px; text-align: right; }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }
        
        .modal.active { display: flex; }
        
        .modal-box {
            background: #2a2a3e;
            border: 1px solid #45475a;
            border-radius: 8px;
            padding: 24px;
            width: 90%;
            max-width: 400px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.8);
        }
        
        .modal-box h2 { margin-top: 0; color: #89dceb; }
        .modal-box input { width: 100%; padding: 10px; margin-top: 8px; border: 1px solid #45475a; background: #313244; color: #ececf1; border-radius: 4px; }
        .modal-box .buttons { display: flex; gap: 8px; margin-top: 16px; }
        .modal-box button { flex: 1; padding: 10px; border: 1px solid #45475a; background: #313244; color: #89dceb; border-radius: 4px; cursor: pointer; }
        .modal-box button.primary { background: #89dceb; color: #1e1e2e; font-weight: 700; }
        .modal-box button:hover { opacity: 0.8; }
CSS;
require 'includes/header.php';
?>

<div class="login-wrapper" id="loginWrapper">
    <div class="login-box">
        <h1>FTP Manager</h1>
        <p class="subtitle">GearGaoPro Server</p>
        <form id="loginForm">
            <label>Host:</label>
            <input type="text" value="geargaopro.com" readonly class="read-only">
            
            <label>Port:</label>
            <input type="text" value="21" readonly class="read-only">
            
            <label>Username:</label>
            <input type="text" value="geargao" readonly class="read-only">
            
            <label>Password:</label>
            <input type="password" id="ftpPassword" name="password" placeholder="••••••••" required autofocus>
            
            <button type="submit">🔐 เชื่อมต่อ FTP</button>
            <div id="loginMessage"></div>
        </form>
    </div>
</div>

<div class="manager" id="manager">
    <div class="toolbar">
        <button id="syncBtn" title="Sync files">🔄 Sync</button>
        <button id="uploadBtn" title="Upload selected file">📤 อัพโหลด →</button>
        <button id="deleteRemoteBtn" title="Delete selected remote file">🗑️ ลบ</button>
        <button id="mkdirRemoteBtn" title="Create new folder">📁 โฟลเดอร์ใหม่</button>
        <button id="logoutBtn" title="Logout">🚪 ออกจากระบบ</button>
    </div>
    
    <div class="content">
        <div class="panel">
            <div class="panel-header">
                <div>
                    <div>📂 Local (ฝั่งนี้)</div>
                    <div class="breadcrumb" id="localBreadcrumb">/</div>
                </div>
                <button id="backLocalBtn" style="background: transparent; border: none; color: #89dceb; cursor: pointer; font-size: 1.2rem;">⬅</button>
            </div>
            <ul class="file-list" id="localList"></ul>
        </div>
        
        <div class="panel">
            <div class="panel-header">
                <div>
                    <div>🌐 Remote Server</div>
                    <div class="breadcrumb" id="remoteBreadcrumb">/public_html/</div>
                </div>
                <button id="backRemoteBtn" style="background: transparent; border: none; color: #89dceb; cursor: pointer; font-size: 1.2rem;">⬅</button>
            </div>
            <ul class="file-list" id="remoteList"></ul>
        </div>
    </div>
</div>

<div class="modal" id="mkdirModal">
    <div class="modal-box">
        <h2>📁 สร้างโฟลเดอร์ใหม่</h2>
        <input type="text" id="mkdirName" placeholder="Folder name">
        <div class="buttons">
            <button onclick="document.getElementById('mkdirModal').classList.remove('active')">ยกเลิก</button>
            <button class="primary" onclick="createFolder()">สร้าง</button>
        </div>
    </div>
</div>

<script>
    const API_URL = '';
    let ftpPassword = '';
    let localPath = '';
    let remotePath = '';
    let selectedLocalFile = null;
    let selectedRemoteFile = null;
    let syncDiffs = [];
    
    document.getElementById('loginForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        ftpPassword = document.getElementById('ftpPassword').value;
        
        try {
            const response = await fetch(API_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `password=${encodeURIComponent(ftpPassword)}&action=list_local`
            });
            
            if (response.ok) {
                document.getElementById('loginWrapper').style.display = 'none';
                document.getElementById('manager').classList.add('active');
                remotePath = '';
                await loadLocalFiles();
                await loadRemoteFiles();
            } else {
                const data = await response.json();
                showMessage('loginMessage', data.message || 'Connection failed', 'error');
            }
        } catch (error) {
            showMessage('loginMessage', 'Error: ' + error.message, 'error');
        }
    });
    
    function showMessage(elementId, msg, type) {
        const el = document.getElementById(elementId);
        el.innerHTML = `<div class="message ${type}">${msg}</div>`;
        if (type === 'success') setTimeout(() => el.innerHTML = '', 3000);
    }
    
    async function loadLocalFiles() {
        try {
            const response = await fetch(API_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `password=${encodeURIComponent(ftpPassword)}&action=list_local&dir=${encodeURIComponent(localPath)}`
            });
            const data = await response.json();
            
            if (data.status === 'success') {
                renderFileList('localList', data.files, 'local');
                document.getElementById('localBreadcrumb').textContent = localPath || '/';
            }
        } catch (error) {
            console.error('Load local files error:', error);
        }
    }
    
    async function loadRemoteFiles() {
        try {
            const response = await fetch(API_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `password=${encodeURIComponent(ftpPassword)}&action=list_remote&dir=${encodeURIComponent(remotePath)}`
            });
            const data = await response.json();
            
            if (data.status === 'success') {
                renderFileList('remoteList', data.files, 'remote');
                document.getElementById('remoteBreadcrumb').textContent = '/public_html/' + remotePath;
            }
        } catch (error) {
            console.error('Load remote files error:', error);
        }
    }
    
    function renderFileList(elementId, files, side) {
        const list = document.getElementById(elementId);
        list.innerHTML = '';
        
        files.forEach(file => {
            const li = document.createElement('li');
            li.className = 'file-item';
            if (syncDiffs.includes(file.path)) li.classList.add('diff');
            
            const icon = file.is_dir ? '📁' : '📄';
            const size = file.is_dir ? '-' : formatSize(file.size);
            
            li.innerHTML = `
                <span class="file-icon">${icon}</span>
                <span class="file-name">${file.name}</span>
                <span class="file-size">${size}</span>
            `;
            
            li.addEventListener('click', () => selectFile(file, side, li));
            li.addEventListener('dblclick', () => enterFolder(file, side));
            
            list.appendChild(li);
        });
    }
    
    function selectFile(file, side, element) {
        document.querySelectorAll(`.file-list li.${side === 'local' ? 'local' : 'remote'}`).forEach(el => el.classList.remove('selected'));
        if (side === 'local') {
            selectedLocalFile = file;
            document.querySelectorAll('#localList li').forEach(el => el.classList.remove('selected'));
        } else {
            selectedRemoteFile = file;
            document.querySelectorAll('#remoteList li').forEach(el => el.classList.remove('selected'));
        }
        element.classList.add('selected');
    }
    
    function enterFolder(file, side) {
        if (!file.is_dir) return;
        
        if (side === 'local') {
            localPath = file.path;
            loadLocalFiles();
        } else {
            remotePath = file.path;
            loadRemoteFiles();
        }
    }
    
    document.getElementById('backLocalBtn').addEventListener('click', () => {
        localPath = localPath ? localPath.split('/').slice(0, -1).join('/') : '';
        loadLocalFiles();
    });
    
    document.getElementById('backRemoteBtn').addEventListener('click', () => {
        remotePath = remotePath ? remotePath.split('/').slice(0, -1).join('/') : '';
        loadRemoteFiles();
    });
    
    document.getElementById('uploadBtn').addEventListener('click', async () => {
        if (!selectedLocalFile || selectedLocalFile.is_dir) {
            alert('Select a file to upload');
            return;
        }
        
        try {
            const response = await fetch(API_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `password=${encodeURIComponent(ftpPassword)}&action=upload&local_file=${encodeURIComponent(selectedLocalFile.path)}&remote_dir=${encodeURIComponent(remotePath)}`
            });
            const data = await response.json();
            
            if (data.status === 'success') {
                showMessage('toolbar', data.message, 'success');
                await loadRemoteFiles();
            } else {
                alert(data.message);
            }
        } catch (error) {
            alert('Upload error: ' + error.message);
        }
    });
    
    document.getElementById('deleteRemoteBtn').addEventListener('click', async () => {
        if (!selectedRemoteFile) {
            alert('Select a file to delete');
            return;
        }
        
        if (!confirm('Delete ' + selectedRemoteFile.name + '?')) return;
        
        try {
            const response = await fetch(API_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `password=${encodeURIComponent(ftpPassword)}&action=delete_remote&path=${encodeURIComponent(selectedRemoteFile.path)}`
            });
            const data = await response.json();
            
            if (data.status === 'success') {
                showMessage('toolbar', data.message, 'success');
                await loadRemoteFiles();
            } else {
                alert(data.message);
            }
        } catch (error) {
            alert('Delete error: ' + error.message);
        }
    });
    
    document.getElementById('mkdirRemoteBtn').addEventListener('click', () => {
        document.getElementById('mkdirModal').classList.add('active');
    });
    
    async function createFolder() {
        const name = document.getElementById('mkdirName').value;
        if (!name) return;
        
        try {
            const response = await fetch(API_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `password=${encodeURIComponent(ftpPassword)}&action=mkdir_remote&name=${encodeURIComponent(name)}&dir=${encodeURIComponent(remotePath)}`
            });
            const data = await response.json();
            
            if (data.status === 'success') {
                document.getElementById('mkdirModal').classList.remove('active');
                document.getElementById('mkdirName').value = '';
                await loadRemoteFiles();
            } else {
                alert(data.message);
            }
        } catch (error) {
            alert('Create folder error: ' + error.message);
        }
    }
    
    document.getElementById('syncBtn').addEventListener('click', async () => {
        try {
            const response = await fetch(API_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `password=${encodeURIComponent(ftpPassword)}&action=sync`
            });
            const data = await response.json();
            
            if (data.status === 'success') {
                syncDiffs = data.diffs;
                document.getElementById('syncBtn').textContent = '🔄 ส่งทั้งหมด (' + syncDiffs.length + ')';
                showMessage('toolbar', 'Found ' + syncDiffs.length + ' files to sync', 'success');
                await loadLocalFiles();
                await loadRemoteFiles();
            }
        } catch (error) {
            alert('Sync error: ' + error.message);
        }
    });
    
    document.getElementById('logoutBtn').addEventListener('click', () => {
        location.reload();
    });
    
    function formatSize(bytes) {
        if (bytes === 0) return '0 B';
        const k = 1024;
        const sizes = ['B', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
    }
</script>

<?php require 'includes/footer.php'; ?>
