<footer style="background:#050505;border-top:1px solid rgba(201,168,76,0.1);padding:40px 20px 28px;margin-top:auto;">
    <div style="max-width:1100px;margin:0 auto;">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:32px;margin-bottom:32px;">
            <div>
                <svg viewBox="0 0 220 36" height="28" xmlns="http://www.w3.org/2000/svg" style="margin-bottom:12px;">
                    <circle cx="14" cy="18" r="10" fill="none" stroke="#c9a84c" stroke-width="2.5"/>
                    <rect x="8" y="13" width="12" height="10" rx="3" fill="#050505" stroke="#c9a84c" stroke-width="2"/>
                    <circle cx="36" cy="18" r="10" fill="none" stroke="#c9a84c" stroke-width="2.5"/>
                    <rect x="30" y="13" width="12" height="10" rx="3" fill="#050505" stroke="#c9a84c" stroke-width="2"/>
                    <circle cx="58" cy="18" r="10" fill="none" stroke="#c9a84c" stroke-width="2.5"/>
                    <rect x="52" y="13" width="12" height="10" rx="3" fill="#050505" stroke="#c9a84c" stroke-width="2"/>
                    <text x="76" y="24" font-family="Georgia,serif" font-size="16" font-weight="700" fill="#c9a84c">Gear</text>
                    <text x="118" y="24" font-family="Georgia,serif" font-size="16" font-weight="700" fill="#f5f5f7">Gao</text>
                    <text x="152" y="24" font-family="Georgia,serif" font-size="16" font-weight="700" fill="#c9a84c">Pro</text>
                </svg>
                <p style="color:#555;font-size:13px;line-height:1.7;margin:0;">เครื่องมือดิจิทัลออนไลน์<br>สำหรับธุรกิจออนไลน์ไทย</p>
            </div>
            <div>
                <div style="color:#888;font-size:11px;font-weight:700;letter-spacing:1px;margin-bottom:12px;">เครื่องมือ</div>
                <div style="display:flex;flex-direction:column;gap:8px;">
                    <a href="/tool-compress-pdf.php" style="color:#666;font-size:13px;text-decoration:none;transition:color 0.2s;" onmouseover="this.style.color='#c9a84c'" onmouseout="this.style.color='#666'">Compress PDF</a>
                    <a href="/tool-qr-generator.php" style="color:#666;font-size:13px;text-decoration:none;transition:color 0.2s;" onmouseover="this.style.color='#c9a84c'" onmouseout="this.style.color='#666'">QR Generator</a>
                    <a href="/tool-image-tools.php" style="color:#666;font-size:13px;text-decoration:none;transition:color 0.2s;" onmouseover="this.style.color='#c9a84c'" onmouseout="this.style.color='#666'">Image Tools</a>
                    <a href="/tool-pdf-tools.php" style="color:#666;font-size:13px;text-decoration:none;transition:color 0.2s;" onmouseover="this.style.color='#c9a84c'" onmouseout="this.style.color='#666'">PDF Tools</a>
                    <a href="/tool-short-url.php" style="color:#666;font-size:13px;text-decoration:none;transition:color 0.2s;" onmouseover="this.style.color='#c9a84c'" onmouseout="this.style.color='#666'">ย่อลิงก์</a>
                    <a href="/tool-remove-bg.php" style="color:#666;font-size:13px;text-decoration:none;transition:color 0.2s;" onmouseover="this.style.color='#c9a84c'" onmouseout="this.style.color='#666'">Remove Background</a>
                </div>
            </div>
            <div>
                <div style="color:#888;font-size:11px;font-weight:700;letter-spacing:1px;margin-bottom:12px;">บริษัท</div>
                <div style="display:flex;flex-direction:column;gap:8px;">
                    <a href="/about.php" style="color:#666;font-size:13px;text-decoration:none;" onmouseover="this.style.color='#c9a84c'" onmouseout="this.style.color='#666'">เกี่ยวกับเรา</a>
                    <a href="/contact.php" style="color:#666;font-size:13px;text-decoration:none;" onmouseover="this.style.color='#c9a84c'" onmouseout="this.style.color='#666'">ติดต่อเรา</a>
                    <a href="/privacy.php" style="color:#666;font-size:13px;text-decoration:none;" onmouseover="this.style.color='#c9a84c'" onmouseout="this.style.color='#666'">นโยบายความเป็นส่วนตัว</a>
                    <a href="/login.php" style="color:#666;font-size:13px;text-decoration:none;" onmouseover="this.style.color='#c9a84c'" onmouseout="this.style.color='#666'">เข้าสู่ระบบ</a>
                </div>
            </div>
        </div>
        <div style="border-top:1px solid rgba(255,255,255,0.04);padding-top:20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
            <p style="color:#444;font-size:12px;margin:0;">© <?= date('Y') ?> GearGaoPro. All rights reserved.</p>
            <p style="color:#333;font-size:12px;margin:0;">Made with ❤️ for Thai online business</p>
        </div>
    </div>
</footer>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const hamburger = document.querySelector('.nav-hamburger');
    if (hamburger) {
        hamburger.addEventListener('click', function() {
            document.querySelector('.nav-links').classList.toggle('open');
        });
    }
});
</script>
</body>
</html>
