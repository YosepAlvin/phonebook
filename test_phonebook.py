import os
import json
from phonebook import Phonebook

def test_phonebook():
    test_file = 'test_contacts.json'
    # Hapus file test jika sudah ada
    if os.path.exists(test_file):
        os.remove(test_file)
    
    pb = Phonebook(test_file)
    
    # Test tambah kontak
    pb.add_contact("Budi", "08123456789")
    
    # Verifikasi data di memori
    assert len(pb.contacts) == 1
    assert pb.contacts[0]['name'] == "Budi"
    
    # Verifikasi data di file
    assert os.path.exists(test_file)
    with open(test_file, 'r') as f:
        data = json.load(f)
        assert len(data) == 1
        assert data[0]['name'] == "Budi"
    
    print("Verifikasi Berhasil: Tambah dan Simpan data bekerja dengan baik.")
    
    # Cleanup
    if os.path.exists(test_file):
        os.remove(test_file)

if __name__ == "__main__":
    test_phonebook()
