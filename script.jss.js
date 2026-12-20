const SCRIPT_URL = "MASUKKAN_URL_APPS_SCRIPT_DI_SINI";

async function kirimPesanan(dataPesanan) {
  try {
    const response = await fetch(SCRIPT_URL, {
      method: "POST",
      body: JSON.stringify(dataPesanan)
    });

    const hasil = await response.json();

    if (hasil.status === "success") {
      alert("Pesanan berhasil disimpan!");
    } else {
      alert("Pesanan gagal disimpan.");
    }

  } catch (error) {
    console.error(error);
    alert("Terjadi kesalahan saat mengirim pesanan.");
  }
}