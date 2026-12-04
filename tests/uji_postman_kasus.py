# -*- coding: utf-8 -*-
"""Daftar kasus uji API Lumin Park yang dipakai penyusun collection Postman.

Satu sumber untuk tiga luaran: berkas collection Postman
(postman/LuminPark-API-Testing.postman_collection.json), pelaksanaan headless
lewat newman, dan laporan Word sepuluh kolom (ID, Nama, Skenario, Deskripsi,
Langkah Uji, Data Uji, Hasil yang Diharapkan, Hasil Aktual, Status, Catatan).

Struktur satu kasus (KASUS):
    C(id, fitur, nama, jenis, skenario, langkah, data_uji, harapan, method, path,
      deskripsi=..., auth=..., body=..., expect=..., simpan=..., cek=..., pra=...,
      tulis=..., rujukan=...)

    auth      : super | admin | sales | sales2 | none | palsu | lama | baru
                (memilih header Authorization yang dirender ke dalam request)
    body      : string JSON mentah; placeholder {{var}} diisi Postman saat berjalan
    expect    : daftar kode status yang diterima (lebih dari satu berarti pilihan)
    simpan/cek: potongan JavaScript yang ditempel pada test script request
    tulis     : True bila request mengubah data; request tulis dilewati saat
                environment memakai read_only=1 (mis. instance Railway yang live)

Struktur satu alur UAT (ALUR): langkah end-to-end satu peran yang langkahnya
dijalankan berurutan; baris laporan memakai hasil gabungan langkah-langkahnya.
"""

AKUN = {
    "super": "superadmin@gmail.com",
    "admin": "admin.sales@luminpark.com",
    "sales": "sales@luminpark.com",
    "sales2": "sales2@luminpark.com",
    "konsumen": "konsumen@luminpark.com",
}
SANDI = "password123"

NAMA_PERAN = {"super": "Super Admin", "admin": "Admin Sales", "sales": "Sales",
              "sales2": "Sales cadangan", "none": "tanpa token", "palsu": "token palsu",
              "lama": "token lama", "baru": "token hasil perpanjangan"}

KEPALA = [
    ("LOG", "Autentikasi dan Login"),
    ("SES", "Sesi Login, Notifikasi, dan Jejak Audit"),
    ("AKS", "Role-Based Access Control"),
    ("PRY", "Manajemen Data Proyek"),
    ("PIL", "Pemisahan Data per Sales"),
    ("UNI", "Manajemen Data Unit Perumahan"),
    ("KON", "Manajemen Calon Konsumen dan Follow Up"),
    ("BKG", "Skema Pembayaran dan Pemesanan Unit"),
    ("BYR", "Pencatatan dan Verifikasi Pembayaran"),
    ("SLS", "Manajemen Data Sales dan Kinerja"),
    ("DSH", "Dashboard Tiap Aktor"),
    ("LPO", "Laporan, Ekspor, dan Laporan Khusus Sales"),
    ("PUB", "Halaman Publik Konsumen"),
    ("SET", "Pengaturan Sistem dan Halaman Publik"),
    ("PRF", "Profil Akun"),
    ("NFP", "Kebutuhan Non-Fungsional"),
]

_PERSIAAN = [
    dict(
        id="PM-SET-01", nama="Ambil penanda pelaksanaan unik", jenis="Persiapan",
        skenario="Setiap pelaksanaan membuat data uji dengan kode berakhiran angka acak "
                 "agar tidak bertabrakan dengan pelaksanaan sebelumnya.",
        langkah=["Jalankan folder 00 Persiapan.", "Variabel uin terisi otomatis oleh skrip pra-permintaan."],
        data_uji="Date.now() enam digit terakhir", harapan="Variabel uin terisi",
        method="GET", path="/public/settings", auth="none", expect=[200], tulis=False,
        pra="pm.collectionVariables.set('uin', Date.now().toString().slice(-6));",
    ),
    dict(
        id="PM-SET-02", nama="Login Super Admin", jenis="Persiapan",
        skenario="Mengambil token Super Admin sebagai dasar permintaan tulis.",
        langkah=["Kirim POST /api/login dengan kredensial super admin.",
                 "Simpan access_token ke variabel token_super."],
        data_uji="email=superadmin@gmail.com, password=password123",
        harapan="HTTP 200 dan variabel token_super terisi",
        method="POST", path="/login", auth="none", expect=[200], tulis=False,
        body='{"email": "{{email_super}}", "password": "{{sandi_uji}}"}',
        simpan="pm.collectionVariables.set('token_super', json.access_token);",
        cek="pm.expect(json.access_token).to.be.a('string');",
    ),
    dict(
        id="PM-SET-03", nama="Login Admin Sales", jenis="Persiapan",
        skenario="Mengambil token Admin Sales untuk uji hanya-lihat.",
        langkah=["Kirim POST /api/login dengan kredensial Admin Sales.",
                 "Simpan access_token ke variabel token_admin."],
        data_uji="email=admin.sales@luminpark.com, password=password123",
        harapan="HTTP 200 dan variabel token_admin terisi",
        method="POST", path="/login", auth="none", expect=[200], tulis=False,
        body='{"email": "{{email_admin}}", "password": "{{sandi_uji}}"}',
        simpan="pm.collectionVariables.set('token_admin', json.access_token);",
    ),
    dict(
        id="PM-SET-04", nama="Login Sales", jenis="Persiapan",
        skenario="Mengambil token sales pemilik data uji.",
        langkah=["Kirim POST /api/login dengan kredensial sales.",
                 "Simpan access_token ke variabel token_sales."],
        data_uji="email=sales@luminpark.com, password=password123",
        harapan="HTTP 200 dan variabel token_sales terisi",
        method="POST", path="/login", auth="none", expect=[200], tulis=False,
        body='{"email": "{{email_sales}}", "password": "{{sandi_uji}}"}',
        simpan="pm.collectionVariables.set('token_sales', json.access_token);",
    ),
    dict(
        id="PM-SET-05", nama="Login sales kedua", jenis="Persiapan",
        skenario="Mengambil token sales lain sebagai pembanding pemisahan data.",
        langkah=["Kirim POST /api/login dengan kredensial sales2.",
                 "Simpan access_token ke variabel token_sales2."],
        data_uji="email=sales2@luminpark.com, password=password123",
        harapan="HTTP 200 dan variabel token_sales2 terisi",
        method="POST", path="/login", auth="none", expect=[200], tulis=False,
        body='{"email": "{{email_sales2}}", "password": "{{sandi_uji}}"}',
        simpan="pm.collectionVariables.set('token_sales2', json.access_token);",
    ),
    dict(
        id="PM-SET-06", nama="Ambil id proyek dan cluster acuan", jenis="Persiapan",
        skenario="Seluruh request berikutnya memakai id proyek/cluster yang benar-benar ada "
                 "pada lingkungan tujuan, bukan id yang dihafal.",
        langkah=["Kirim GET /api/clusters dengan token Super Admin.",
                 "Simpan cluster_id dan project_id baris pertama."],
        data_uji="token super_admin", harapan="HTTP 200 dan kedua variabel terisi",
        method="GET", path="/clusters", auth="super", expect=[200], tulis=False,
        simpan="pm.collectionVariables.set('cluster_id', json.data[0].id);\n"
               "pm.collectionVariables.set('project_id', json.data[0].project_id || 1);",
        cek="pm.expect(json.data.length).to.be.above(0);",
    ),
    dict(
        id="PM-SET-07", nama="Ambil unit tersedia dan unit berbooking", jenis="Persiapan",
        skenario="Uji penapis dan uji penolakan membutuhkan dua unit dengan status berbeda.",
        langkah=["Kirim GET /api/units?status=available lalu simpan unit_sedia_id.",
                 "Kirim GET /api/units?status=booking lalu simpan unit_booking_id bila ada."],
        data_uji="penapis status=available dan status=booking",
        harapan="HTTP 200 dengan variabel unit_sedia_id terisi",
        method="GET", path="/units?status=available", auth="super", expect=[200], tulis=False,
        pra="pm.sendRequest({url: pm.collectionVariables.get('base_url') + '/units?status=booking', "
            "header: {Accept: 'application/json', Authorization: 'Bearer ' + pm.collectionVariables.get('token_super')}}, "
            "(e, r) => { if (!e && r.code === 200) { const b = JSON.parse(r.text()); "
            "if (b.data && b.data[0]) pm.collectionVariables.set('unit_booking_lama_id', b.data[0].id); } });",
        simpan="pm.collectionVariables.set('unit_sedia_id', json.data[0].id);",
    ),
    dict(
        id="PM-SET-08", nama="Ambil id skema pembayaran", jenis="Persiapan",
        skenario="Booking membutuhkan skema tunai keras dan skema bertahap yang aktif.",
        langkah=["Kirim GET /api/payment-schemes dengan token Super Admin.",
                 "Simpan skema_cash_keras_id dan skema_bertahap_id berdasarkan nama skema."],
        data_uji="daftar skema hasil seeder", harapan="HTTP 200 dengan kedua variabel terisi",
        method="GET", path="/payment-schemes", auth="super", expect=[200], tulis=False,
        simpan="const keras = json.data.find(s => /keras/i.test(s.name)) || json.data[0];\n"
               "const bertahap = json.data.find(s => /bertahap|kpr|mortgage/i.test(s.name)) || json.data[1] || json.data[0];\n"
               "pm.collectionVariables.set('skema_cash_keras_id', keras.id);\n"
               "pm.collectionVariables.set('skema_bertahap_id', bertahap.id);\n"
               "pm.collectionVariables.set('skema_dp_percent', keras.down_payment_percent || 30);",
        cek="pm.expect(json.data.length).to.be.above(0);",
    ),
    dict(
        id="PM-SET-09", nama="Siapkan unit kosong milik pengujian", jenis="Persiapan",
        skenario="Alur booking dijalankan di atas unit khusus agar data demo tidak berubah status.",
        langkah=["Kirim POST /api/units dengan kode UJI-<uin>.",
                 "Simpan unit_kosong_id untuk dipakai folder BKG dan BYR."],
        data_uji="unit_code=UJI-{{uin}}, status=available, harga 725.000.000",
        harapan="HTTP 201 dan variabel unit_kosong_id terisi",
        method="POST", path="/units", auth="super", expect=[201], tulis=True,
        body='{"unit_code": "UJI-{{uin}}", "cluster_id": {{cluster_id}}, "unit_type": "Modern Tropical Uji", '
             '"land_size": 60, "building_size": 45, "price": 725000000, "status": "available", '
             '"description": "Unit khusus pengujian Postman."}',
        simpan="pm.collectionVariables.set('unit_kosong_id', json.data.id);",
    ),
    dict(
        id="PM-SET-10", nama="Siapkan calon konsumen hot milik pengujian", jenis="Persiapan",
        skenario="Booking hanya boleh dibuat dari prospek berstatus hot, jadi prospek uji dibuat "
                 "lebih dulu beserta nomor telepon yang belum pernah dipakai.",
        langkah=["Kirim POST /api/customer-leads dengan token sales dan status hot.",
                 "Simpan lead_hot_baru_id."],
        data_uji="nama=Prospek Uji {{uin}}, telepon=0812{{uin}}, status=hot",
        harapan="HTTP 201 dan variabel lead_hot_baru_id terisi",
        method="POST", path="/customer-leads", auth="sales", expect=[201], tulis=True,
        body='{"name": "Prospek Uji {{uin}}", "phone": "0812{{uin}}", "email": "prospek.{{uin}}@luminpark.test", '
             '"address": "Jl. Uji Coba 1", "status": "hot", "budget": 800000000, "source": "manual"}',
        simpan="pm.collectionVariables.set('lead_hot_baru_id', json.data.id);",
    ),
    dict(
        id="PM-SET-11", nama="Ambil profil dan akun sales pembanding", jenis="Persiapan",
        skenario="Beberapa request membutuhkan sales_profiles.id (kolom sales_id pada booking) "
                 "dan user.id milik sales utama.",
        langkah=["Kirim GET /api/sales dengan token Super Admin.",
                 "Simpan sales_user_id dan sales_profil_id baris pertama."],
        data_uji="daftar sales hasil seeder", harapan="HTTP 200 dengan kedua variabel terisi",
        method="GET", path="/sales", auth="super", expect=[200], tulis=False,
        simpan="pm.collectionVariables.set('sales_user_id', json.data[0].id);\n"
               "pm.collectionVariables.set('sales_profil_id', json.data[0].sales_profile ? json.data[0].sales_profile.id : 1);",
    ),
    dict(
        id="PM-SET-12", nama="Ambil telepon konsumen yang sudah terdaftar", jenis="Persiapan",
        skenario="Uji keunikan nomor handphone memakai nomor yang pasti sudah ada di basis data.",
        langkah=["Kirim GET /api/customer-leads dengan token Super Admin.",
                 "Simpan telepon_lama dan lead_lain_id dari baris pertama."],
        data_uji="daftar lead hasil seeder", harapan="HTTP 200 dan variabel telepon_lama terisi",
        method="GET", path="/customer-leads", auth="super", expect=[200], tulis=False,
        simpan="pm.collectionVariables.set('telepon_lama', json.data[0].phone);\n"
               "pm.collectionVariables.set('lead_seed_id', json.data[0].id);",
    ),
]

KASUS = [
    # ---------------------------------------------------------------- LOG
    C := None,
]
