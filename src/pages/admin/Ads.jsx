import { useState } from 'react'
import Header from '../../components/Header'
import Footer from '../../components/Footer'

const emplacements = { haut: 'Bannière haut', cote: 'Colonne latérale', bas: 'Bas de page' }
function dateFr(d) { if (!d) return ''; const [y, m, day] = d.split('-'); return `${day}/${m}/${y}` }

const initialAds = [
  { id: 1, titre: 'Pub matériaux construction', image: '', emplacement: 'haut', date_debut: '2026-11-01', date_fin: '2026-11-30', affichages: 142, actif: true },
  { id: 2, titre: 'Magasin outillage Casablanca', image: '', emplacement: 'cote', date_debut: '2026-11-10', date_fin: '2026-12-10', affichages: 87, actif: false },
]

function Ads({ user, setUser }) {
  const [ads, setAds] = useState(initialAds)
  const [showForm, setShowForm] = useState(false)
  const [form, setForm] = useState({ titre: '', emplacement: 'haut', date_debut: '', date_fin: '' })

  // Active ou désactive une publicité
  function toggleAd(id) {
    setAds(ads.map(a => a.id === id ? { ...a, actif: !a.actif } : a))
  }

  function deleteAd(id) {
    if (window.confirm('Supprimer cette publicité ?')) {
      setAds(ads.filter(a => a.id !== id))
    }
  }

  function handleSubmit(e) {
    e.preventDefault()
    setAds([...ads, { id: Date.now(), ...form, image: '', affichages: 0, actif: true }])
    setShowForm(false)
    setForm({ titre: '', emplacement: 'haut', date_debut: '', date_fin: '' })
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <h1>Publicités</h1>
          <p><button className="btn" onClick={() => setShowForm(!showForm)}>+ Ajouter une publicité</button></p>

          {/* Formulaire d'ajout */}
          {showForm && (
            <div className="card">
              <h2>Nouvelle publicité</h2>
              <form onSubmit={handleSubmit}>
                <div className="grid2">
                  <div className="row"><label>Titre</label><input type="text" value={form.titre} onChange={e => setForm({ ...form, titre: e.target.value })} required /></div>
                  <div className="row">
                    <label>Emplacement</label>
                    <select value={form.emplacement} onChange={e => setForm({ ...form, emplacement: e.target.value })}>
                      {Object.entries(emplacements).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
                    </select>
                  </div>
                  <div className="row"><label>Image (JPG, PNG, WEBP – 2 Mo max)</label><input type="file" accept="image/*" /></div>
                  <div className="row"><label>Date de début</label><input type="date" value={form.date_debut} onChange={e => setForm({ ...form, date_debut: e.target.value })} required /></div>
                  <div className="row"><label>Date de fin</label><input type="date" value={form.date_fin} onChange={e => setForm({ ...form, date_fin: e.target.value })} required /></div>
                </div>
                <button className="btn" type="submit">Enregistrer</button>
                <button className="btn gray" type="button" onClick={() => setShowForm(false)} style={{ marginLeft: '10px' }}>Annuler</button>
              </form>
            </div>
          )}

          {/* Tableau des publicités */}
          <div className="card table-wrap">
            {ads.length === 0 ? <p>Aucune publicité.</p> : (
              <table>
                <thead>
                  <tr><th>Image</th><th>Titre</th><th>Emplacement</th><th>Période</th><th>Affichages</th><th>Actif</th><th></th></tr>
                </thead>
                <tbody>
                  {ads.map(a => (
                    <tr key={a.id}>
                      <td>
                        {a.image && <img src={a.image} alt="" style={{ maxWidth: '90px', maxHeight: '50px', borderRadius: '6px' }} />}
                      </td>
                      <td>{a.titre}</td>
                      <td>{emplacements[a.emplacement]}</td>
                      <td>{dateFr(a.date_debut)} → {dateFr(a.date_fin)}</td>
                      <td>{a.affichages}</td>
                      <td>{a.actif ? <span className="badge actif">Oui</span> : <span className="badge inactif">Non</span>}</td>
                      <td className="actions">
                        <button className="btn small gray" onClick={() => toggleAd(a.id)}>{a.actif ? 'Désactiver' : 'Activer'}</button>
                        <button className="btn small red" onClick={() => deleteAd(a.id)}>Supprimer</button>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            )}
          </div>
        </section>
      </main>
      <Footer />
    </>
  )
}

export default Ads
