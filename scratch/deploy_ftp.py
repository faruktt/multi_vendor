import ftplib
import os
import sys
import time

FTP_HOST = 'srv790.hstgr.io'
FTP_USER = 'u311796885.ebsbazar.com'
FTP_PASS = 'Ebsbazar.com12'
REMOTE_ROOT = '/public_html'

FILES = [
    'app/Http/Controllers/Shop/CheckoutController.php',
    'app/Http/Controllers/Shop/PublicLandingPageController.php',
    'resources/views/shop/checkout/index.blade.php',
    'resources/views/shop/landing/show.blade.php',
]

def get_ftp():
    ftp = ftplib.FTP()
    ftp.connect(FTP_HOST, 21, timeout=60)
    ftp.login(FTP_USER, FTP_PASS)
    ftp.set_pasv(True)
    return ftp

def upload_file(rel_path, base_dir):
    local_path = os.path.join(base_dir, rel_path.replace('/', os.sep))
    remote_path = REMOTE_ROOT + '/' + rel_path
    remote_dir = os.path.dirname(remote_path)

    if not os.path.exists(local_path):
        print(f"[MISSING] {local_path}")
        return False

    for attempt in range(1, 4):
        try:
            ftp = get_ftp()
            # Ensure dir
            parts = [p for p in remote_dir.split('/') if p]
            curr = ''
            for p in parts:
                curr += '/' + p
                try:
                    ftp.cwd(curr)
                except Exception:
                    try:
                        ftp.mkd(curr)
                    except Exception:
                        pass
            ftp.cwd(remote_dir)
            filename = os.path.basename(remote_path)
            try:
                ftp.delete(f'.in.{filename}.')
            except Exception:
                pass
            print(f"Uploading {rel_path} -> {remote_path} (attempt {attempt})...")
            with open(local_path, 'rb') as f:
                ftp.storbinary(f'STOR {filename}', f)
            ftp.quit()
            print(f"[OK] {rel_path}")
            return True
        except Exception as e:
            print(f"[ERROR attempt {attempt}] {e}")
            time.sleep(2)
    return False

def clear_view_cache():
    try:
        ftp = get_ftp()
        views_dir = REMOTE_ROOT + '/storage/framework/views'
        ftp.cwd(views_dir)
        files = ftp.nlst()
        count = 0
        for f in files:
            if f.endswith('.php'):
                try:
                    ftp.delete(f)
                    count += 1
                except Exception:
                    pass
        ftp.quit()
        print(f"Cleared {count} cached views.")
    except Exception as e:
        print(f"Cache clear warning: {e}")

def main():
    base_dir = os.path.abspath(os.path.join(os.path.dirname(__file__), '..'))
    for rel_path in FILES:
        success = upload_file(rel_path, base_dir)
        if not success:
            print(f"Failed to upload {rel_path}")
            sys.exit(1)

    clear_view_cache()
    print("All files deployed successfully!")

if __name__ == '__main__':
    main()
