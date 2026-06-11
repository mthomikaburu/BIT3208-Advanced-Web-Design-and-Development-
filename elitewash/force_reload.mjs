import fs from 'fs';
import path from 'path';

function walk(dir) {
    const files = fs.readdirSync(dir);
    for (const f of files) {
        const full = path.join(dir, f);
        const stat = fs.statSync(full);
        if (stat.isDirectory()) walk(full);
        else if (f.endsWith('.html')) {
            let content = fs.readFileSync(full, 'utf8');
            if (content.includes('src="api.js') || content.includes("src='api.js")) {
                content = content.replace(/src=["']api\.js[^"']*["']/g, 'src="api.js?v=99"');
                content = content.replace(/src=["']\.\.\/api\.js[^"']*["']/g, 'src="../api.js?v=99"');
            }
            if (content.includes('src="script.js') || content.includes("src='script.js")) {
                content = content.replace(/src=["']script\.js[^"']*["']/g, 'src="script.js?v=99"');
                content = content.replace(/src=["']\.\.\/script\.js[^"']*["']/g, 'src="../script.js?v=99"');
            }
            if (content.includes('src="../api.js') && content.includes('admin/')) {
                // already handled above
            }
            fs.writeFileSync(full, content, 'utf8');
            console.log('Updated:', full);
        }
    }
}

walk(path.join(__dirname, 'elitewash'));
