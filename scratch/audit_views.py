import os
import re
import json

base_dir = r"\\192.168.132.22\www\checkseet\app\Views\layout"

results = []

for root, dirs, files in os.walk(base_dir):
    for f in files:
        if not f.endswith('.php'):
            continue
        filepath = os.path.join(root, f)
        relpath = os.path.relpath(filepath, base_dir)
        parts = relpath.split(os.sep)
        # parts: [device, view_type (input/history), category (production/startup/foregoing), filename]
        if len(parts) >= 4:
            device = parts[0]
            view_type = parts[1] # input or history
            category = parts[2]  # production, startup, foregoing
            process = os.path.splitext(parts[3])[0]
        else:
            continue
        
        with open(filepath, 'r', encoding='utf-8', errors='ignore') as fp:
            content = fp.read()
            
        has_ok_ng_select = bool(re.search(r'<option[^>]*>.*(OK|NG).*</option>', content, re.I))
        has_checkmark_select = bool(re.search(r'<option[^>]*>.*[✔✖].*</option>', content))
        has_v_x_select = bool(re.search(r'<option[^>]*>[VX]</option>', content, re.I))
        
        # Check table orientation hints in history
        # Horizontal (ke kanan): typically loop through rows of parameters, with columns for dates/shifts or foreach($alldata as $row) across <th>/<td>
        # Vertical (ke bawah): typically table with parameter columns in <thead> and foreach($alldata as $row) creates <tr>
        has_daily_check = bool(re.search(r'daily\s*check', content, re.I))
        has_foregoing_section = bool(re.search(r'foregoing', content, re.I))
        
        results.append({
            'device': device,
            'view_type': view_type,
            'category': category,
            'process': process,
            'relpath': relpath,
            'has_ok_ng_select': has_ok_ng_select,
            'has_checkmark_select': has_checkmark_select,
            'has_v_x_select': has_v_x_select,
            'has_daily_check': has_daily_check,
            'has_foregoing_section': has_foregoing_section
        })

print(f"Total files scanned: {len(results)}")
with open(r"\\192.168.132.22\www\checkseet\scratch\audit_summary.json", "w") as out:
    json.dump(results, out, indent=2)
