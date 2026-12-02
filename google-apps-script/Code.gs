function doPost(event) {
  const body = parseRequest_(event);
  if (!isValidRequest_(body)) {
    return jsonResponse_({ ok: false, error_code: 'invalid_request' });
  }

  const properties = PropertiesService.getScriptProperties();
  const secret = properties.getProperty('LARAVEL_INTEGRATION_SECRET');
  if (!secret || !validSignature_(body, secret)) {
    return jsonResponse_({ ok: false, error_code: 'unauthorized' });
  }

  const lock = LockService.getScriptLock();
  lock.waitLock(10000);

  try {
    const cache = CacheService.getScriptCache();
    const nonceKey = 'request:' + body.nonce;
    if (cache.get(nonceKey)) {
      return jsonResponse_({ ok: false, error_code: 'replayed_request' });
    }
    cache.put(nonceKey, '1', 600);

    const parentId = properties.getProperty('DRIVE_PARENT_FOLDER_ID');
    if (!parentId) {
      return jsonResponse_({
        ok: false,
        error_code: 'drive_parent_not_configured',
      });
    }

    const parent = DriveApp.getFolderById(parentId);
    const matchingFolders = parent.getFoldersByName(body.folder_name);
    const folder = matchingFolders.hasNext()
      ? matchingFolders.next()
      : parent.createFolder(body.folder_name);

    try {
      folder.addEditor(body.access_email);
    } catch (error) {
      return jsonResponse_({
        ok: false,
        error_code: 'drive_permission_failed',
        folder_id: folder.getId(),
        folder_url: folder.getUrl(),
      });
    }

    return jsonResponse_({
      ok: true,
      folder_id: folder.getId(),
      folder_url: folder.getUrl(),
      access_email: body.access_email,
    });
  } finally {
    lock.releaseLock();
  }
}

function parseRequest_(event) {
  try {
    return JSON.parse(event.postData.contents);
  } catch (error) {
    return null;
  }
}

function isValidRequest_(body) {
  if (!body || body.action !== 'provision_folder') return false;
  if (!/^[0-9]+$/.test(String(body.client_id || ''))) return false;
  if (!/^[0-9]+$/.test(String(body.timestamp || ''))) return false;
  if (!/^[0-9a-f-]{36}$/i.test(String(body.nonce || ''))) return false;
  if (!/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/.test(String(body.access_email || ''))) return false;
  if (typeof body.folder_name !== 'string' || body.folder_name.length > 180) return false;
  if (body.folder_name.indexOf('FOUCreative Client ' + body.client_id) !== 0) return false;
  if (!/^[0-9a-f]{64}$/i.test(String(body.signature || ''))) return false;

  const ageSeconds = Math.abs(Math.floor(Date.now() / 1000) - Number(body.timestamp));
  return ageSeconds <= 300;
}

function validSignature_(body, secret) {
  const canonical = [
    String(body.action),
    String(body.timestamp),
    String(body.nonce),
    String(body.client_id),
    String(body.folder_name),
    String(body.access_email),
  ].join('\n');
  const expected = bytesToHex_(
    Utilities.computeHmacSha256Signature(canonical, secret, Utilities.Charset.UTF_8)
  );
  return constantTimeEquals_(expected, String(body.signature).toLowerCase());
}

function bytesToHex_(bytes) {
  return bytes.map(function (byte) {
    const value = (byte + 256) % 256;
    return ('0' + value.toString(16)).slice(-2);
  }).join('');
}

function constantTimeEquals_(left, right) {
  if (left.length !== right.length) return false;
  let difference = 0;
  for (let index = 0; index < left.length; index += 1) {
    difference |= left.charCodeAt(index) ^ right.charCodeAt(index);
  }
  return difference === 0;
}

function jsonResponse_(body) {
  return ContentService
    .createTextOutput(JSON.stringify(body))
    .setMimeType(ContentService.MimeType.JSON);
}
