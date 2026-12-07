import { useState, useEffect } from 'react'
import Header from '../../components/Header'
import Footer from '../../components/Footer'
import Badge from '../../components/Badge'
import { api } from '../../services/api'

const moisNoms = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre']

function money(n) { return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' DH' }

function Salaries({ user, setUser }) {
  const now = new Date()
  const [mois, setMois] = useState(now.getMonth() + 1)
  const [annee, setAnnee] = useState(now.getFullYear())
  const [salaries, setSalaries] = useState([])
  const [loading, setLoading] = useState(true)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState('')

  async function loadSalaries(m = mois, a = annee) {
    setLoading(true)
    setError('')
    try {
      const res = await api.get(`/salaries?mois=${m}&annee=${a}`)
      setSalaries(res.data.salaries || [])
    } catch (err) {
      setError(err.message)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    loadSalaries(mois, annee)
  }, [])

  function handleShow(e) {
    e.preventDefault()
    setSuccess('')
    loadSalaries(mois, annee)
  }

  async function handleGenerate() {
    setError('')
    setSuccess('')
    setBusy(true)
    try {
      const res = await api.post('/salaries/generate', { mois, annee })
      setSalaries(res.data.salaries || [])
      setSuccess(res.message || 'Fiches de paie générées.')
    } catch (err) {
      setError(err.message)
    } finally {
      setBusy(false)
    }
  }

  async function markPaye(id) {
    if (!window.confirm('Confirmer le paiement ?')) return
    setError('')
    setSuccess('')
    try {
      const res = await api.post(`/salaries/${id}/pay`)
      setSalaries(res.data.salaries || [])
      setSuccess(res.message || 'Salaire marqué comme payé.')
    } catch (err) {
      setError(err.message)
    }
  }

  const totNet = salaries.reduce((acc, s) => acc + Number(s.salaire_net), 0)
  const totRet = salaries.reduce((acc, s) => acc + Number(s.retenues), 0)

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <h1>Salaires mensuels</h1>

          {error && <div className="flash err">{error}</div>}
          {success && <div className="flash ok">{success}</div>}

          {/* Sélecteur de période + bouton générer */}
          <div className="card" style={{ display: 'flex', gap: '10px', flexWrap: 'wrap', alignItems: 'center' }}>
            <form onSubmit={handleShow} style={{ display: 'flex', gap: '10px', flexWrap: 'wrap' }}>
              <select style={{ maxWidth: '180px' }} value={mois} onChange={e => setMois(Number(e.target.value))}>
                {Array.from({ length: 12 }, (_, i) => i + 1).map(m => (
                  <option key={m} value={m}>{moisNoms[m]}</option>
                ))}
              </select>
              <input type="number" value={annee} onChange={e => setAnnee(Number(e.target.value))} style={{ maxWidth: '110px' }} />
              <button className="btn" type="submit">Afficher</button>
            </form>
            <button className="btn green" type="button" onClick={handleGenerate} disabled={busy}>
              {busy ? 'Calcul en cours...' : 'Générer / recalculer les fiches'}
            </button>
          </div>

          {/* Totaux */}
          <div className="stats">
            <div className="stat"><b>{money(totNet)}</b>Total salaires nets</div>
            <div className="stat"><b>{money(totRet)}</b>Total retenues</div>
          </div>

          <div className="card table-wrap">
            {loading ? (
              <p className="muted">Chargement des fiches de paie...</p>
            ) : salaries.length === 0 ? (
              <p>Aucune fiche générée pour cette période. Cliquez sur « Générer / recalculer les fiches ».</p>
            ) : (
              <table>
                <thead>
                  <tr><th>Ouvrier</th><th>Métier</th><th>Base</th><th>Jours d'absence</th><th>Retenues</th><th>Net</th><th>Statut</th><th></th></tr>
                </thead>
                <tbody>
                  {salaries.map(s => (
                    <tr key={s.id}>
                      <td>{s.ouvrier}</td><td>{s.metier}</td><td>{money(s.salaire_base)}</td>
                      <td>{s.jours_absence}</td><td>{money(s.retenues)}</td>
                      <td><b>{money(s.salaire_net)}</b></td>
                      <td><Badge statut={s.statut} /></td>
                      <td>
                        {s.statut === 'a_payer' && (
                          <button className="btn small green" onClick={() => markPaye(s.id)}>Marquer payé</button>
                        )}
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

export default Salaries
