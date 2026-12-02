<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create(['name' => 'Administrator', 'username' => 'admin', 'password' => 'admin123', 'role' => 'admin']);
        User::create(['name' => 'Petugas Piket', 'username' => 'piket', 'password' => 'piket123', 'role' => 'piket']);

        // 'kelas' => [(nama wali, tidak dipakai lagi), [ [nama, nis, jk], ... ]]
        $data = [
            'RPL' => ['Istaqim Mulkhoir, S.Kom', [
                ['AHMAD BAIHAQI', '242510060', 'L'],
                ['AIRA KALYA HADI', '242510061', 'P'],
                ['ALVIAN CAHYA SAPUTRA', '242510062', 'L'],
                ['ALYA FATHARANI', '242510063', 'P'],
                ['ANDRI SAPUTRA', '242510064', 'L'],
                ['ARYA SATRIA PRATAMA', '242510065', 'L'],
                ['CHESTA MAHARDIKA', '242510066', 'L'],
                ['DAFFA NABIL ARYADITAMA', '242510067', 'L'],
                ['DESTIA SALMA PUTRI LESTARI', '242510068', 'P'],
                ['FAUZIAN AHMAD PURNOMO', '242510069', 'L'],
                ['IMELDA PUTRI', '242510070', 'P'],
                ['INTAN RUMAISHA', '242510071', 'P'],
                ['LUSIANA PUTRI', '242510072', 'P'],
                ['MOCHAMAD FAKHRI ABDUL AZIZ', '242510073', 'L'],
                ['MUHAMMAD AFGAN AKHTAR', '242510074', 'L'],
                ['MUHAMMAD LUTHFI HADYAN FATHONI', '242510075', 'L'],
                ['MUHAMMAD RAMADHANI AFFAN YODYA', '242510076', 'L'],
                ['MUHAMMAD REZVAN RAKA YANUAR', '242510077', 'L'],
                ['MUHAMMAD SULTAN RASYA', '242510078', 'L'],
                ['NICKLAS FAHRI ZAIDAN', '242510079', 'L'],
                ['NISA RAMADANI', '242510080', 'P'],
                ['PANDU PRASETIO', '242510081', 'L'],
                ['RADHIYYA BARIQ KAUTSAR', '242510082', 'L'],
                ['RAYSA NURWITA', '242510083', 'P'],
                ['REBOWA MIFTAHURRAHMAN', '242510084', 'L'],
                ['REVANSKY NIKO ANGGARA PRATAMA', '242510085', 'L'],
                ['ZALFA AZFAR HAFIDZ', '242510086', 'L'],
                ['ZYELIN HASAN', '242510087', 'P'],
            ]],
            'DKV' => ['Kartina Dahari, S.Pd', [
                ['ALICIA RAHMA KURNIAWAN', '242510088', 'P'],
                ['ALYA SEPTY RAMADHANI', '242510089', 'P'],
                ['ALSYA KIRANI DEWI', '242510090', 'P'],
                ['ANGELIA BRILIANA ASABA', '242510091', 'P'],
                ['DIORI SYADIQAH', '242510092', 'L'],
                ['EKI AGUS RAMDANI', '242510093', 'L'],
                ['FACHRI MOCHAMAD HANAFY', '242510094', 'L'],
                ['FADLI ZAKKI HAITSAM (S)', '242510095', 'L'],
                ['FATTAN AHMAD AZKAN', '242510096', 'L'],
                ['GALANG SAMUDRA (S)', '242510097', 'L'],
                ['JUNDY TYAGA RAMADHANA ARAHDIYAN', '242510098', 'L'],
                ['KAINDRA RHAKA DHIEFA', '242510099', 'L'],
                ['KINANTHI WIDIAN PUTRI', '242510100', 'P'],
                ['MAKLON META (S)', '242510101', 'L'],
                ['MALIKA NURAL ABABIL', '242510102', 'L'],
                ['NADYA SHAFWAH', '242510103', 'P'],
                ['NASYA ALZAHRA FADILLAH', '242510104', 'P'],
                ['NAURA HATSABITA NUR AZKA RAMADINI', '242510105', 'P'],
                ['RAHMA SYAHHARANI AZZAHRA', '242510106', 'P'],
                ['REY SYAHPUTRA WIDJAYA', '242510107', 'L'],
                ['RIASTIANTI LAURA PUTRI', '242510108', 'P'],
                ['RIFKY HANIF HIDAYATULLAH', '242510109', 'L'],
                ['SAFA ALZENA SUKARNO PUTRA', '242510110', 'L'],
                ['SERUNY ANWAR', '242510111', 'P'],
                ['SHABRINA HUMAYRA', '242510112', 'P'],
                ['SYIFA SETYARINI', '242510113', 'P'],
                ['TIARA KIRANA PUTRI', '242510114', 'P'],
                ['TIRTA FADHOIL', '242510115', 'L'],
                ['ZASKIA AYATUL HUSNA', '242510116', 'P'],
                ['SITI RISMA RAMADANTI', '242510117', 'P'],
            ]],
            'TKR' => ['Wandi Wahyudi, S.Pd.I', [
                ['ADITYA WAHYU', '242510001', 'L'],
                ['AKBAR SOPIAN', '242510004', 'L'],
                ['ALDI SUSANTO', '242510005', 'L'],
                ['ANDRI FIRMANSYAH', '242510006', 'L'],
                ['BINTANG SYAH DENA', '242510007', 'L'],
                ['FARIS FIKRI MUHAIMIN', '242510008', 'L'],
                ['FATHIR GALANT SAPUTRA', '242510009', 'L'],
                ['KIKI NOVRIANSYAH', '242510010', 'L'],
                ['M SUKMA SULAKSONO', '242510011', 'L'],
                ['M. FAHREZA DAFFA RATDIANSYAH', '242510012', 'L'],
                ['MUHAMAD AZRIEL FIRDAUS', '242510013', 'L'],
                ['MUHAMAD FARIZ FATHURAHMAN', '242510014', 'L'],
                ['MUHAMMAD ALVIAN', '242510015', 'L'],
                ['MUHAMMAD ARIF DARMAWAN', '242510016', 'L'],
                ['MUHAMMAD AZKA ULINNUHA', '242510017', 'L'],
                ['MUHAMMAD FATHUR RAHMAN', '242510018', 'L'],
                ['MUHAMMAD NAFIS', '242510019', 'L'],
                ['PASHA MONTHLY', '242510020', 'L'],
                ['RAFIF ANDREANSYAH PUTRA', '242510021', 'L'],
                ['RAIHAN FIERY IBRAHIM', '242510022', 'L'],
                ['RAIHAN YUDISTIRA', '242510023', 'L'],
                ['RAISYA ADITYA HERMAWAN', '242510024', 'L'],
                ['RAKA PRATAMA', '242510025', 'L'],
                ['RAMA DANI WIJAYA', '242510026', 'L'],
                ['RAYYAN AHMADDINEJAD', '242510027', 'L'],
                ['ROYHAN UBAIDILLAH', '242510028', 'L'],
                ['YUDISTIRA ABYAN LAKATAMA', '242510029', 'L'],
            ]],
            'TSM' => ['Abdullah Al Muttaqin, S.Si', [
                ['ATHARAFI SHAFWAN', '242510051', 'L'],
                ['FATHIR FAIDHURRAHMAN EFFENDI', '242510052', 'L'],
                ['HILMAN ZAKY MAULANA', '242510054', 'L'],
                ['KEVIN AGNA PRATAMA', '242510055', 'L'],
                ['MUHAMMAD ILYAS ARSYAD', '242510056', 'L'],
                ['OMAR RAHMAN AL FARIZI (S)', '242510057', 'L'],
                ['RAIHAN IHZA MAHARDIKA', '242510058', 'L'],
                ['RINALDI FEBRIANSYAH ARBAIN', '242510059', 'L'],
                ['ADIKA ALVIN PUTRA', '242510030', 'L'],
                ['ALPIN NUR YAFI NS', '242510031', 'L'],
                ['ARI SESARIO', '242510032', 'L'],
                ['ARYA DWI PUTRA', '242510033', 'L'],
                ['AVANZA NAUVFAL FIRDAUS', '242510034', 'L'],
                ['DANISH FARZAL HIDAYAT', '242510035', 'L'],
                ['FADHIL ARYA MUKHTI', '242510036', 'L'],
                ['FARREL JERICHO OVENA TELAUMBANUA', '242510038', 'L'],
                ['ISMAIL', '242510040', 'L'],
                ['M AL KHALIFI', '242510041', 'L'],
                ['MUHAMAD FAIZAL', '242510042', 'L'],
                ['MUHAMMAD ARBIANDRA FATURRAHMAN', '242510043', 'L'],
                ['MUHAMMAD RESKY PRATAMA', '242510044', 'L'],
                ['MUHAMMAD RIAN SAPUTRA', '242510045', 'L'],
                ['NUR MUHAMAD BADAWI', '242510046', 'L'],
                ['OMAR AL-BASYIR', '242510047', 'L'],
                ['RADIT WIDJANARKO', '242510048', 'L'],
                ['JAZIL KHAIRI ADZKA', '242510118', 'L'],
                ['DAFFA DANI YUWONO', '242510119', 'L'],
                ['AHMAD FAISAL ALBY', '242510049', 'L'],
                ['ANANDA KRIDA PUTRA', '242510050', 'L'],
            ]],
        ];

        foreach ($data as $namaKelas => [, $daftar]) {
            $kelas = Kelas::create(['nama_kelas' => $namaKelas]);

            foreach ($daftar as [$nama, $nis, $jk]) {
                $user = User::create(['name' => $nama, 'username' => $nis, 'password' => $nis, 'role' => 'siswa']);
                Siswa::create([
                    'user_id' => $user->id,
                    'kelas_id' => $kelas->id,
                    'no_absen' => 0,
                    'nis' => $nis,
                    'nama' => $nama,
                    'jenis_kelamin' => $jk,
                ]);
            }
            Siswa::urutkan($kelas->id); // nomor absen 1..n urut abjad
        }
    }
}