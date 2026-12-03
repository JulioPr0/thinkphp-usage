![ThinkPHP]([https://box.kancloud.cn/5a0aaa69a5ff42657b5c4715f3d49221](https://camo.githubusercontent.com/4aaa5be302c0d177edab574f592be587e6c7500c313302e09084ab2c1a0e7225/68747470733a2f2f7777772e7468696e6b7068702e636e2f75706c6f6164732f696d616765732f32303233303633302f33303063383536373635616634643861653735386335303331383566383733392e706e67))

# ThinkPHP 6.0

[![Status Build](https://travis-ci.org/top-think/framework.svg?branch=6.0)](https://travis-ci.org/top-think/framework)
[![Kualitas Kode](https://scrutinizer-ci.com/g/top-think/framework/badges/quality-score.png?b=6.0)](https://scrutinizer-ci.com/g/top-think/framework/?branch=6.0)
[![Cakupan Pengujian](https://scrutinizer-ci.com/g/top-think/framework/badges/coverage.png?b=6.0)](https://scrutinizer-ci.com/g/top-think/framework/?branch=6.0)
[![Total Unduhan](https://poser.pugx.org/topthink/framework/downloads)](https://packagist.org/packages/topthink/framework)
[![Versi Stabil Terbaru](https://poser.pugx.org/topthink/framework/v/stable)](https://packagist.org/packages/topthink/framework)
[![Versi PHP](https://img.shields.io/badge/php-%3E%3D7.1-8892BF.svg)](https://www.php.net/)
[![Lisensi](https://poser.pugx.org/topthink/framework/license)](https://packagist.org/packages/topthink/framework)

Arsitektur inti ThinkPHP 6.0 ditulis ulang menggunakan PHP 7.1 dan dioptimalkan lebih lanjut.

[Marketplace Layanan Aplikasi Resmi](https://market.topthink.com) | [`ThinkAPI` — Layanan API Terpadu Resmi](https://docs.topthink.com/think-api/)

## Fitur Utama

- Menggunakan sistem tipe ketat PHP 7 (strict mode).
- Mendukung lebih banyak standar PSR.
- Dukungan multi-aplikasi secara native.
- Mendukung injeksi layanan sistem (service injection).
- ORM dapat digunakan sebagai komponen mandiri.
- Penambahan komponen Filesystem.
- Sistem event yang sepenuhnya baru.
- Template engine dipisahkan dari inti framework.
- Fungsi internal diimplementasikan sebagai middleware.
- Penyempurnaan mekanisme session.
- Dukungan logging melalui berbagai channel.
- Standardisasi antarmuka ekstensi.
- Console yang lebih andal.
- Peningkatan dukungan untuk Swoole dan coroutine.
- Integrasi yang lebih baik dengan IDE.
- Penyeragaman dan penyederhanaan berbagai cara penggunaan framework.

> Persyaratan lingkungan runtime ThinkPHP 6.0 menurut dokumentasi asli adalah PHP 7.2 atau lebih baru, serta kompatibel dengan PHP 8.1.

## Instalasi

Buat proyek baru menggunakan Composer:

```bash
composer create-project topthink/think tp
```

> **Catatan:** Perintah asli di atas tidak mengunci versi ThinkPHP. Jika proyek harus menggunakan ThinkPHP 6.0, tentukan batasan versi yang sesuai agar Composer tidak memasang versi mayor yang lebih baru.

Jalankan server pengembangan:

```bash
cd tp
php think run
```

Setelah server berjalan, buka alamat berikut melalui browser:

[http://localhost:8000](http://localhost:8000)

Jika ingin memperbarui framework sesuai batasan versi dalam `composer.json`, jalankan:

```bash
composer update topthink/framework
```

## Dokumentasi

[Manual Pengembangan Lengkap ThinkPHP 6.0](https://www.kancloud.cn/manual/thinkphp6_0/content)

## Standar Penamaan

ThinkPHP 6 mengikuti standar penamaan PSR-2 dan standar autoloading PSR-4.

## Kontribusi Pengembangan

Anda dapat berkontribusi dengan mengirimkan Pull Request (PR) atau membuat Issue pada repositori proyek.

## Informasi Hak Cipta

ThinkPHP dirilis di bawah lisensi sumber terbuka Apache 2.0 dan dapat digunakan secara gratis.

Informasi hak cipta untuk kode sumber dan berkas biner pihak ketiga yang disertakan dalam proyek ini dicantumkan secara terpisah.

Copyright © 2006–2021 by ThinkPHP ([http://thinkphp.cn](http://thinkphp.cn)). All rights reserved.

Merek dagang dan hak cipta ThinkPHP® dimiliki oleh 上海顶想信息科技有限公司 (Shanghai Dingxiang Information Technology Co., Ltd.).

Untuk informasi lebih lanjut, lihat berkas [LICENSE.txt](LICENSE.txt).
