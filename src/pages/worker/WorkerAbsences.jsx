import { useState, useEffect } from 'react'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import Badge from '../../components/Badge'
import { api } from '../../services/api'

const today = new Date().toISOString().split('T')[0]

function money(n) { return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' DH' }
function dateFr(d) { if (!d) return ''; const [y, m, day] = d.split('-'); return `${day}/${m}/${y}` }

function WorkerAbsences({ user, setUser }) {
  const [absences, setAbsences] = useState([])
  const [form, setForm] = useState({ date_absence: '', motif: '' })
  const [loading, setLoading] = useState(true)
  const [submitting, setSubmitting] = useState(false)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState('')

  useEffect(() => {
    let active = true
    async function loadAbsences() {
      try {
        const res = await api.get('/worker/absences')
        if (active) setAbsences(res.data.absences || [])
      } catch (err) {
        if (active) setError(err.message)
      } finally {
        if (active) setLoading(false)
      }
    }
    loadAbsences()
    return () => { active = false }
  }, [])

  async function handleSubmit(e) {
    e.preventDefault()
    setError('')
    setSuccess('')
    setSubmitting(true)
    try {
      const res = await api.post('/worker/absences', form)
      setAbsences(res.data.absences || [])
      setForm({ date_absence: '', motif: '' })
      setSuccess(res.message || 'Absence déclarée.')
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
          <h1>Mes absences</h1>

          {error && <div className="flash err">{error}</div>}
          {success && <div className="flash ok">{success}</div>}

          {/* Formulaire de déclaration d'absence */}
          <div className="card">
            <h2>Déclarer une absence</h2>
            <p className="muted">Si une mission est prévue ce jour-là, l'administrateur vous remplacera. Une absence non justifiée entraîne une retenue sur votre salaire.</p>
            <form onSubmit={handleSubmit}>
              <div className="grid2">
                <div className="row">
                  <label>Date</label>
                  <input type="date" name="date_absence" min={today} value={form.date_absence} onChange={e => setForm({ ...form, date_absence: e.target.value })} required />
                </div>
                <div className="row">
                  <label>Motif</label>
                  <input type="text" name="motif" maxLength={255} value={form.motif} onChange={e => setForm({ ...form, motif: e.target.value })} />
                </div>
              </div>
              <button className="btn" type="submit" disabled={submitting}>
                {submitting ? 'Envoi...' : 'Déclarer'}
              </button>
            </form>
          </div>

          {/* Historique des absences */}
          <div className="card table-wrap">
            <h2>Historique</h2>
            {loading ? (
              <p className="muted">Chargement de vos absences...</p>
            ) : absences.length === 0 ? (
              <p>Aucune absence.</p>
            ) : (
              <table>
                <thead><tr><th>Date</th><th>Motif</th><th>Statut</th><th>Justifiée</th><th>Retenue</th></tr></thead>
                <tbody>
                  {absences.map((a, i) => (
                    <tr key={a.id || i}>
                      <td>{dateFr(a.date_absence)}</td>
                      <td>{a.motif || '—'}</td>
                      <td><Badge statut={a.statut || (a.justifiee ? 'validee' : 'en_attente')} /></td>
                      <td>{a.justifiee ? 'Oui' : 'Non'}</td>
                      <td>{money(a.retenue)}</td>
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

export default WorkerAbsences
