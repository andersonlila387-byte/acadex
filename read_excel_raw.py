import zipfile
import xml.etree.ElementTree as ET

with zipfile.ZipFile('COS 101- COMP SC.xlsx', 'r') as z:
    strings = []
    if 'xl/sharedStrings.xml' in z.namelist():
        tree = ET.fromstring(z.read('xl/sharedStrings.xml'))
        for t in tree.findall('.//{http://schemas.openxmlformats.org/spreadsheetml/2006/main}t'):
            strings.append(t.text)
    
    sheet = ET.fromstring(z.read('xl/worksheets/sheet1.xml'))
    rows = sheet.findall('.//{http://schemas.openxmlformats.org/spreadsheetml/2006/main}row')
    
    for row in rows[:5]:
        row_data = []
        for c in row.findall('.//{http://schemas.openxmlformats.org/spreadsheetml/2006/main}c'):
            v = c.find('.//{http://schemas.openxmlformats.org/spreadsheetml/2006/main}v')
            if v is not None:
                val = v.text
                if c.get('t') == 's':
                    val = strings[int(val)]
                row_data.append(val)
        print(' | '.join(str(x) for x in row_data))
