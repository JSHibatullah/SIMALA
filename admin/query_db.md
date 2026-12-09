-- QUERY VIEW v_kelola_pesanan --
create or replace view v_kelola_pesanan as 
select p.id_pesanan as kode_pesanan, u.nama_user as nama_pelanggan, p.tgl_masuk as tanggal_masuk, 
	string_agg(distinct l.jenis_layanan, ', ') as jenis_layanan, p.status_pesanan, p.jenis_pesanan
from users u
left join pesanan p on p.id_user = u.id_user
left join detail_pesanan dp on dp.id_pesanan = p.id_pesanan
left join layanan l on l.id_layanan = dp.id_layanan
group by p.id_pesanan, p.tgl_masuk, u.nama_user;

-- QUERY TRIGGER untuk otomatisasi update status --
create or replace function fn_update_waktu_status()
returns trigger as $$
begin
	if old.status_pesanan is distinct from new.status_pesanan then
		new.waktu_update_status = CURRENT_TIMESTAMP;
	end if;
	return new;
end;
$$ language plpgsql;

create trigger trg_update_waktu_status
before update on pesanan
for each row
execute function fn_update_waktu_status();

-- QUERY VIEW v_laporan_pesanan --
create or replace view v_laporan_pesanan as
with total_dibayar as (
	select id_pesanan, sum(jml_bayar) as total_bayar, status_pembayaran
	from pembayaran 
	group by id_pesanan, status_pembayaran order by id_pesanan desc
)
select 
	p.id_pesanan, p.jenis_pesanan, p.status_pesanan, p.total_harga,
	p.tgl_masuk as tanggal_waktu, u.nama_user, string_agg(distinct l.jenis_layanan, ',') as layanan,
	coalesce(max(t.total_bayar), 0) as pendapatan, 
	coalesce(max(t.status_pembayaran), 'Belum Lunas') as status_pembayaran
from pesanan p
join users u on p.id_user = u.id_user
left join detail_pesanan dp on dp.id_pesanan = p.id_pesanan
left join layanan l on dp.id_layanan = l.id_layanan
left join total_dibayar t on t.id_pesanan = p.id_pesanan
group by p.id_pesanan, u.nama_user;

-- QUERY MATERIALIZED VIEW mv_laporan_bulanan --
create materialized view mv_laporan_bulanan as
select
	tanggal_waktu::date as tanggal,
	date_trunc('month', tanggal_waktu)::date as bulan,
	jenis_pesanan,
	status_pesanan,
	count(*) as total_pesanan,
	coalesce(sum(pendapatan), 0) as total_pendapatan
from v_laporan_pesanan
group by tanggal_waktu::date, date_trunc('month', tanggal_waktu)::date, jenis_pesanan, status_pesanan;

-- QUERY MATERIALIZED VIEW mv_laporan_tahunan --
create materialized view mv_laporan_tahunan as
select
	tanggal_waktu::date as tanggal,
	extract(year from tanggal_waktu)::int as tahun,
	jenis_pesanan,
	status_pesanan,
	count(*) as total_pesanan,
	coalesce(sum(pendapatan), 0) as total_pendapatan
from v_laporan_pesanan
group by tanggal_waktu::date, extract(year from tanggal_waktu), jenis_pesanan, status_pesanan;