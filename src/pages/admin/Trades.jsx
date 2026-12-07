import { useState, useEffect } from 'react'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import { api } from '../../services/api'

function money(n) { return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' DH' }

function Trades({ user, setUser }) {
  const [trades, setTrades] = useState([])
  const [form, setForm] = useState({ id: 0, nom: '', tarif_journalier: '' })
  const [editing, setEditing] = useState(false)
  const [loading, setLoading] = useState(true)
  const [submitting, setSubmitting] = useState(false)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState('')

  async function loadTrades() {
    try {
      const res = await api.get('/trades')
      setTrades(res.data.trades || [])
    } catch (err) {
      setError(err.message)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    loadTrades()
  }, [])

  function handleChange(e) {
    setForm({ ...form, [e.target.name]: e.target.value })
  }

  async function handleSubmit(e) {
    e.preventDefault()
    setError('')
    setSuccess('')
    setSubmitting(true)
    try {
      const payload = {
        nom: form.nom,
        tarif_journalier: Number(form.tarif_journalier),
      }
      if (editing) {
        const res = await api.put(`/trades/${form.id}`, payload)
        setSuccess(res.message || 'Métier mis à jour.')
      } else {
        const res = await api.post('/trades', payload)
        setSuccess(res.message || 'Métier ajouté.')
      }
      setForm({ id: 0, nom: '', tarif_journalier: '' })
      setEditing(false)
      await loadTrades()
    } catch (err) {
      setError(err.message)
    } finally {
      setSubmitting(false)
    }
  }

  function handleEdit(t) {
    setError('')
    setSuccess('')
    setForm({ id: t.id, nom: t.nom, tarif_journalier: t.tarif_journalier })
    setEditing(true)
  }

  async function handleDelete(id) {
    if (!window.confirm('Supprimer ce métier ?')) return
    setError('')
    setSuccess('')
    try {
      const res = await api.del(`/trades/${id}`)
      setTrades(trades.filter(t => t.id !== id))
      setSuccess(res.message || 'Métier supprimé.')
    } catch (err) {
      setError(err.message)
    }
  }

  function handleCancel() {
    setEditing(false)
    setForm({ id: 0, nom: '', tarif_journalier: '' })
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <h1>Métiers et tarifs journaliers</h1>

          {error && <div className="flash err">{error}</div>}
          {success && <div className="flash ok">{success}</div>}

          {/* Formulaire d'ajout / modification */}
          <div className="card">
            <h2>{editing ? 'Modifier le métier' : 'Ajouter un métier'}</h2>
            <form onSubmit={handleSubmit}>
              <div className="grid2">
                <div className="row"><label>Nom du métier</label><input type="text" name="nom" value={form.nom} onChange={handleChange} required /></div>
                <div className="row"><label>Tarif journalier (DH)</label><input type="number" step="0.01" min="1" name="tarif_journalier" value={form.tarif_journalier} onChange={handleChange} required /></div>
              </div>
              <button className="btn" type="submit" disabled={submitting}>
                {submitting ? 'Enregistrement...' : 'Enregistrer'}
              </button>
              {editing && <button className="btn gray" type="button" onClick={handleCancel} style={{ marginLeft: '10px' }}>Annuler</button>}
            </form>
          </div>

          {/* Tableau des métiers existants */}
          <div className="card table-wrap">
            {loading ? (
              <p className="muted">Chargement des métiers...</p>
            ) : (
              <table>
                <thead><tr><th>Métier</th><th>Tarif / jour</th><th></th></tr></thead>
                <tbody>
                  {trades.map(t => (
                    <tr key={t.id}>
                      <td>{t.nom}</td><td>{money(t.tarif_journalier)}</td>
                      <td className="actions">
                        <button className="btn small" onClick={() => handleEdit(t)}>Modifier</button>
                        <button className="btn small red" onClick={() => handleDelete(t.id)}>Supprimer</button>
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

export default Trades
