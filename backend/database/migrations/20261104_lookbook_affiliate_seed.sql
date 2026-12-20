-- Development data that makes both partner and customer Lookbook paths usable immediately.
USE QuanLyCuaHangVai;
SET NAMES utf8mb4;

INSERT IGNORE INTO VI_HOA_HONG (MaNV, SoTienHoaHong, TongTichLuy)
SELECT MaNV, 0, 0 FROM NHAN_VIEN;

UPDATE BIEN_THE_SP
SET MaVaiCode = COALESCE(MaVaiCode, CONCAT('#', MaSKU)),
    HinhAnh = COALESCE(HinhAnh, HinhAnhMacro);

-- Local project images for the four customer-facing fabric cards.
UPDATE BIEN_THE_SP SET HinhAnh = '/hinhanh/fabric-silk-gloss.jpg', HinhAnhMacro = '/hinhanh/fabric-silk-gloss.jpg' WHERE MaSKU = 'VAI-ST-04';
UPDATE BIEN_THE_SP SET HinhAnh = '/hinhanh/fabric-cotton-beige.jpg', HinhAnhMacro = '/hinhanh/fabric-cotton-beige.jpg' WHERE MaSKU = 'VAI-CT-12';
UPDATE BIEN_THE_SP SET HinhAnh = '/hinhanh/fabric-cotton-shimmer.jpg', HinhAnhMacro = '/hinhanh/fabric-cotton-shimmer.jpg' WHERE MaSKU = 'VAI-COTTON-04';
UPDATE BIEN_THE_SP SET HinhAnh = '/hinhanh/fabric-velvet.jpg', HinhAnhMacro = '/hinhanh/fabric-velvet.jpg' WHERE MaSKU = 'VAI-VELVET-05';

UPDATE BANG_GIA SET TyLeHoaHong = 5 WHERE TyLeHoaHong = 0;


