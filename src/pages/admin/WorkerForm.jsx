import { useState, useEffect } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import { api } from '../../services/api'

function WorkerForm({ user, setUser }) {
  const { id } = useParams()
  const navigate = useNavigate()
  const isEdit = Boolean(id)

  const [trades, setTrades] = useState([])
  const [form, setForm] = useState({
    nom: '', telephone: '', email: '', password: '', trade_id: '', salaire_mensuel: '', specialites: '', statut: 'actif',
  })
  const [loading, setLoading] = useState(true)
  const [submitting, setSubmitting] = useState(false)
  const [error, setError] = useState('')

  useEffect(() => {
    let active = true
    async function loadFormData() {
      try {
        const tradesRes = await api.get('/trades')
        if (!active) return
        const tradeList = tradesRes.data.trades || []
        setTrades(tradeList)

        if (isEdit) {
          const workerRes = await api.get(`/workers/${id}`)
          if (!active) return
          const w = workerRes.data.worker
          setForm({
            nom: w.nom || '',
            telephone: w.telephone || '',
            email: w.email || '',
            password: '',
            trade_id: String(w.trade_id),
            salaire_mensuel: String(w.salaire_mensuel),
            specialites: w.specialites || '',
            statut: w.statut || 'actif',
          })
        } else if (tradeList.length > 0) {
          setForm(prev => ({ ...prev, trade_id: String(tradeList[0].id) }))
        }
      } catch (err) {
        if (active) setError(err.message)
      } finally {
        if (active) setLoading(false)
      }
    }
    loadFormData()
    return () => { active = false }
  }, [id, isEdit])

  function handleChange(e) {
    setForm({ ...form, [e.target.name]: e.target.value })
  }

  async function handleSubmit(e) {
    e.preventDefault()
    setError('')
    setSubmitting(true)
    try {
      const payload = {
        nom: form.nom,
        telephone: form.telephone,
        email: form.email,
        password: form.password,
        trade_id: Number(form.trade_id),
        salaire_mensuel: Number(form.salaire_mensuel),
        specialites: form.specialites,
        statut: form.statut,
      }
      if (isEdit) {
        await api.put(`/workers/${id}`, payload)
      } else {
        await api.post('/workers', payload)
      }
      navigate('/admin/workers')
    } catch (err) {
      setError(err.message || "Erreur lors de l'enregistrement.")
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <div className="card">
            <h1>{isEdit ? "Modifier l'ouvrier" : 'Nouvel ouvrier'}</h1>
            {error && <div className="flash err">{error}</div>}
            {loading ? (
              <p className="muted">Chargement...</p>
            ) : (
              <form onSubmit={handleSubmit}>
                <div className="grid2">
                  <div className="row"><label>Nom complet</label><input type="text" name="nom" value={form.nom} onChange={handleChange} required /></div>
                  <div className="row"><label>Téléphone</label><input type="text" name="telephone" value={form.telephone} onChange={handleChange} /></div>
                  <div className="row">
                    <label>Email (identifiant de connexion)</label>
                    <input type="email" name="email" value={form.email} onChange={handleChange} disabled={isEdit} required={!isEdit} />
                  </div>
                  <div className="row">
                    <label>Mot de passe {isEdit ? '(vide = inchangé)' : '(6 car. min.)'}</label>
                    <input type="password" name="password" value={form.password} onChange={handleChange} required={!isEdit} minLength={isEdit ? undefined : 6} />
                  </div>
                  <div className="row">
                    <label>Métier</label>
                    <select name="trade_id" value={form.trade_id} onChange={handleChange} required>
                      <option value="">-- Choisir --</option>
                      {trades.map(t => <option key={t.id} value={t.id}>{t.nom}</option>)}
                    </select>
                  </div>
                  <div className="row"><label>Salaire mensuel (DH)</label><input type="number" step="0.01" min="1" name="salaire_mensuel" value={form.salaire_mensuel} onChange={handleChange} required /></div>
                </div>
                <div className="row"><label>Spécialités</label><input type="text" name="specialites" value={form.specialites} onChange={handleChange} /></div>
                {isEdit && (
                  <div className="row">
                    <label>Statut</label>
                    <select name="statut" value={form.statut} onChange={handleChange}>
                      <option value="actif">Actif</option>
                      <option value="inactif">Inactif</option>
                    </select>
                  </div>
                )}
                <button className="btn" type="submit" disabled={submitting}>
                  {submitting ? 'Enregistrement...' : 'Enregistrer'}
                </button>
                <Link className="btn gray" to="/admin/workers" style={{ marginLeft: '10px' }}>Annuler</Link>
              </form>
            )}
          </div>
        </section>
      </main>
      <Footer />
    </>
  )
}

export default WorkerForm
