USE satit_it_borrow;
SET NAMES utf8mb4;

UPDATE admins
SET fullname = 'ผู้ดูแลระบบ'
WHERE username = 'admin';

UPDATE equipment
SET unit = 'เครื่อง'
WHERE id = 1;

UPDATE equipment
SET equipment_name = 'สาย HDMI',
    unit = 'เส้น'
WHERE id = 2;

UPDATE equipment
SET equipment_name = 'ไมค์ลอย',
    unit = 'ชุด'
WHERE id = 3;
