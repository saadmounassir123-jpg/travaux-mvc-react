import { useState } from 'react'
import Header from '../../components/Header'
import Footer from '../../components/Footer'

const today = new Date().toISOString().split('T')[0]

const initialAbsences = [
  { id: 1, date_absence: '2026-11-14', motif: 'Maladie', justifiee: false, retenue: 150 },
  { id: 2, date_absence: '2026-10-20', motif: '', justifiee: true, retenue: 0 },
]

function money(n) { return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 2 }) + ' DH' }
function dateFr(d) { if (!d) return ''; const [y, m, day] = d.split('-'); return `${day}/${m}/${y}` }

function WorkerAbsences({ user, setUser }) {
  const [absences, setAbsences] = useState(initialAbsences)
  const [form, setForm] = useState({ date_absence: '', motif: '' })

  function handleSubmit(e) {
    e.preventDefault()
    // Ajoute l'absence en tête de liste
    setAbsences([{ id: Date.now(), ...form, justifiee: false, retenue: 0 }, ...absences])
    setForm({ date_absence: '', motif: '' })
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <main className="wrap layout">
        <section className="main">
          <h1>Mes absences</h1>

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
              <button className="btn" type="submit">Déclarer</button>
            </form>
          </div>

          {/* Historique des absences */}
          <div className="card table-wrap">
            <h2>Historique</h2>
            {absences.length === 0 ? <p>Aucune absence.</p> : (
              <table>
                <thead><tr><th>Date</th><th>Motif</th><th>Justifiée</th><th>Retenue</th></tr></thead>
                <tbody>
                  {absences.map((a, i) => (
                    <tr key={i}>
                      <td>{dateFr(a.date_absence)}</td>
                      <td>{a.motif}</td>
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
