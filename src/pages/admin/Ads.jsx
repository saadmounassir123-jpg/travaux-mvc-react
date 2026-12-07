import { useState, useEffect } from 'react'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import { api } from '../../services/api'

const emplacements = { haut: 'Bannière haut', cote: 'Colonne latérale', bas: 'Bas de page' }
function dateFr(d) { if (!d) return ''; const [y, m, day] = d.split('-'); return `${day}/${m}/${y}` }

function Ads({ user, setUser }) {
  const [ads, setAds] = useState([])
  const [showForm, setShowForm] = useState(false)
  const [form, setForm] = useState({ titre: '', emplacement: 'haut', date_debut: '', date_fin: '' })
  const [imageFile, setImageFile] = useState(null)
  const [loading, setLoading] = useState(true)
  const [submitting, setSubmitting] = useState(false)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState('')

  useEffect(() => {
    let active = true
    async function loadAds() {
      try {
        const res = await api.get('/ads')
        if (active) setAds(res.data.ads || [])
      } catch (err) {
        if (active) setError(err.message)
      } finally {
        if (active) setLoading(false)
      }
    }
    loadAds()
    return () => { active = false }
  }, [])

  async function toggleAd(id) {
    setError('')
    setSuccess('')
    try {
      const res = await api.put(`/ads/${id}/toggle`)
      const updated = res.data.ad
      setAds(ads.map(a => a.id === id ? updated : a))
      setSuccess(res.message || 'Statut mis à jour.')
    } catch (err) {
      setError(err.message)
    }
  }

  async function deleteAd(id) {
    if (!window.confirm('Supprimer cette publicité ?')) return
    setError('')
    setSuccess('')
    try {
      const res = await api.del(`/ads/${id}`)
      setAds(ads.filter(a => a.id !== id))
      setSuccess(res.message || 'Publicité supprimée.')
    } catch (err) {
      setError(err.message)
    }
  }

  async function handleSubmit(e) {
    e.preventDefault()
    setError('')
    setSuccess('')
    setSubmitting(true)
    try {
      let res
      if (imageFile) {
        const fd = new FormData()
        fd.append('titre', form.titre)
        fd.append('emplacement', form.emplacement)
        fd.append('date_debut', form.date_debut)
        fd.append('date_fin', form.date_fin)
        fd.append('image', imageFile)
        res = await api.postForm('/ads', fd)
      } else {
        res = await api.post('/ads', form)
      }
      setAds([res.data.ad, ...ads])
      setShowForm(false)
      setForm({ titre: '', emplacement: 'haut', date_debut: '', date_fin: '' })
      setImageFile(null)
      setSuccess(res.message || 'Publicité ajoutée.')
    } catch (err) {
      setError(err.message)
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <h1>Publicités</h1>
          <p><button className="btn" onClick={() => setShowForm(!showForm)}>+ Ajouter une publicité</button></p>

          {error && <div className="flash err">{error}</div>}
          {success && <div className="flash ok">{success}</div>}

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
                  <div className="row"><label>Image (JPG, PNG, WEBP – 2 Mo max)</label><input type="file" accept="image/*" onChange={e => setImageFile(e.target.files?.[0] || null)} /></div>
                  <div className="row"><label>Date de début</label><input type="date" value={form.date_debut} onChange={e => setForm({ ...form, date_debut: e.target.value })} required /></div>
                  <div className="row"><label>Date de fin</label><input type="date" value={form.date_fin} onChange={e => setForm({ ...form, date_fin: e.target.value })} required /></div>
                </div>
                <button className="btn" type="submit" disabled={submitting}>
                  {submitting ? 'Enregistrement...' : 'Enregistrer'}
                </button>
                <button className="btn gray" type="button" onClick={() => setShowForm(false)} style={{ marginLeft: '10px' }}>Annuler</button>
              </form>
            </div>
          )}

          {/* Tableau des publicités */}
          <div className="card table-wrap">
            {loading ? (
              <p className="muted">Chargement des publicités...</p>
            ) : ads.length === 0 ? <p>Aucune publicité.</p> : (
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
