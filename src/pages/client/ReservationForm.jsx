import { useState, useEffect, useMemo } from 'react'
import { useNavigate, useParams, Link } from 'react-router-dom'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import { api } from '../../services/api'

function money(n) { return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' DH' }

function ReservationForm({ user, setUser }) {
  const { tradeId, id } = useParams()
  const isEdit = Boolean(id)
  const navigate = useNavigate()
  const today = new Date().toISOString().split('T')[0]

  const [trades, setTrades] = useState([])
  const [form, setForm] = useState({
    trade_id: tradeId ?? '',
    nombre_ouvriers: 1,
    date_debut: today,
    date_fin: today,
    adresse: user?.adresse || '',
    description: '',
  })
  const [loading, setLoading] = useState(true)
  const [submitting, setSubmitting] = useState(false)
  const [error, setError] = useState('')

  useEffect(() => {
    let active = true
    async function loadData() {
      try {
        const tradesRes = await api.get('/trades')
        if (!active) return
        setTrades(tradesRes.data.trades || [])

        if (isEdit) {
          const res = await api.get(`/reservations/${id}`)
          if (!active) return
          const r = res.data.reservation
          setForm({
            trade_id: String(r.trade_id),
            nombre_ouvriers: r.nombre_ouvriers,
            date_debut: r.date_debut,
            date_fin: r.date_fin,
            adresse: r.adresse || '',
            description: r.description || '',
          })
        }
      } catch (err) {
        if (active) setError(err.message)
      } finally {
        if (active) setLoading(false)
      }
    }
    loadData()
    return () => { active = false }
  }, [id, isEdit])

  function handleChange(e) {
    setForm({ ...form, [e.target.name]: e.target.value })
  }

  const estimatedTotal = useMemo(() => {
    const selectedTrade = trades.find(t => String(t.id) === String(form.trade_id))
    if (!selectedTrade || !form.date_debut || !form.date_fin) return 0
    const d1 = new Date(form.date_debut)
    const d2 = new Date(form.date_fin)
    const diffDays = Math.floor((d2 - d1) / 86400000) + 1
    if (diffDays <= 0) return 0
    return Number(selectedTrade.tarif_journalier) * diffDays * (Number(form.nombre_ouvriers) || 0)
  }, [trades, form.trade_id, form.date_debut, form.date_fin, form.nombre_ouvriers])

  async function handleSubmit(e) {
    e.preventDefault()
    setError('')
    setSubmitting(true)
    try {
      const payload = {
        trade_id: Number(form.trade_id),
        nombre_ouvriers: Number(form.nombre_ouvriers),
        date_debut: form.date_debut,
        date_fin: form.date_fin,
        adresse: form.adresse,
        description: form.description,
      }
      if (isEdit) {
        await api.put(`/reservations/${id}`, payload)
        navigate(`/reservation/show/${id}`)
      } else {
        await api.post('/reservations', payload)
        navigate('/client/dashboard')
      }
    } catch (err) {
      setError(err.message || 'Impossible d\'enregistrer la réservation.')
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <div className="reservation-layout">
            {/* Formulaire principal */}
            <div className="card">
              <h1>{isEdit ? `Modifier la réservation #${id}` : 'Nouvelle réservation'}</h1>
              {error && <div className="flash err">{error}</div>}
              {loading ? (
                <p className="muted">Chargement du formulaire...</p>
              ) : (
                <form onSubmit={handleSubmit}>
                  <div className="grid2">
                    <div className="row">
                      <label>Métier</label>
                      <select name="trade_id" value={form.trade_id} onChange={handleChange} required>
                        <option value="">-- Choisir un métier --</option>
                        {trades.map(t => (
                          <option key={t.id} value={t.id}>{t.nom} – {money(t.tarif_journalier)}/jour</option>
                        ))}
                      </select>
                    </div>
                    <div className="row">
                      <label>Nombre d'ouvriers</label>
                      <input type="number" name="nombre_ouvriers" min={1} max={20} value={form.nombre_ouvriers} onChange={handleChange} required />
                    </div>
                    <div className="row">
                      <label>Date de début</label>
                      <input type="date" name="date_debut" min={today} value={form.date_debut} onChange={handleChange} required />
                    </div>
                    <div className="row">
                      <label>Date de fin</label>
                      <input type="date" name="date_fin" min={form.date_debut || today} value={form.date_fin} onChange={handleChange} required />
                    </div>
                  </div>
                  <div className="row">
                    <label>Adresse du lieu de travail</label>
                    <input type="text" name="adresse" value={form.adresse} onChange={handleChange} required placeholder="Ex : 12 rue Mohammed V, Casablanca" />
                  </div>
                  <div className="row">
                    <label>Description du travail</label>
                    <textarea name="description" value={form.description} onChange={handleChange} placeholder="Décrivez le travail à réaliser..." />
                  </div>
                  {estimatedTotal > 0 && (
                    <div className="flash ok" style={{ marginBottom: '12px' }}>
                      💰 Prix estimé : <strong>{money(estimatedTotal)}</strong>
                    </div>
                  )}
                  <p className="muted" style={{ marginBottom: '16px' }}>💡 Prix = tarif journalier × nombre de jours × nombre d'ouvriers. Le paiement se fait en dehors du site.</p>
                  <div className="actions">
                    <button className="btn accent" type="submit" disabled={submitting}>
                      {submitting ? 'Envoi en cours...' : (isEdit ? 'Enregistrer les modifications' : 'Envoyer la réservation →')}
                    </button>
                    <Link className="btn gray" to="/client/dashboard">Annuler</Link>
                  </div>
                </form>
              )}
            </div>

            {/* Panneau latéral informatif */}
            <div className="reservation-side">
              <img src="/img/default.svg" alt="Réservation d'ouvrier" loading="lazy" />
              <h3>Réservation simple et rapide</h3>
              <div className="reservation-tip">
                📅 Confirmation sous <strong>24h</strong><br /><br />
                🔄 Remplacement garanti en cas d'absence<br /><br />
                💰 Tarif clair, sans frais cachés<br /><br />
                🛡️ Ouvriers vérifiés et assurés
              </div>
            </div>
          </div>
        </section>
      </main>
      <Footer />
    </>
  )
}

export default ReservationForm
