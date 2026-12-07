import { useState, useEffect } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import Header from '../components/Header'
import Footer from '../components/Footer'
import { api } from '../services/api'

function money(n) {
  return Number(n).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' DH'
}

function Register({ user, setUser }) {
  const [form, setForm] = useState({ nom: '', email: '', telephone: '', password: '', password2: '' })
  const [tradesPreview, setTradesPreview] = useState([])
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(false)
  const navigate = useNavigate()

  useEffect(() => {
    if (user) {
      navigate('/client/dashboard', { replace: true })
    }
  }, [user, navigate])

  useEffect(() => {
    let active = true
    api.get('/trades')
      .then(res => {
        if (active && res?.data?.trades) {
          setTradesPreview(res.data.trades.slice(0, 4))
        }
      })
      .catch(() => {})
    return () => { active = false }
  }, [])

  function handleChange(e) {
    setForm({ ...form, [e.target.name]: e.target.value })
  }

  async function handleSubmit(e) {
    e.preventDefault()
    setError('')

    if (form.password !== form.password2) {
      setError('Les mots de passe ne correspondent pas.')
      return
    }

    setLoading(true)
    try {
      const res = await api.post('/auth/register', form)
      setUser(res.data.user)
      navigate('/client/dashboard')
    } catch (err) {
      setError(err.message || "Erreur lors de l'inscription.")
    } finally {
      setLoading(false)
    }
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <div className="auth-page">
        <div className="auth-visual">
          <img src="/img/hero.svg" alt="Rejoignez LocaOuvriers" loading="lazy" style={{ borderRadius: '12px' }} />
          <h2>Rejoignez LocaOuvriers</h2>
          <p>Créez votre compte client en 30 secondes et accédez à tous nos ouvriers qualifiés.</p>
          <div style={{ marginTop: '28px', display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '12px' }}>
            {tradesPreview.map(t => (
              <div key={t.id} style={{ background: 'rgba(255,255,255,.1)', borderRadius: '10px', padding: '12px', textAlign: 'center', color: '#fff', fontSize: '13px' }}>
                {t.nom}<br /><strong style={{ color: 'var(--accent-light)' }}>{money(t.tarif_journalier)}/j</strong>
              </div>
            ))}
          </div>
        </div>
        <div className="auth-form-wrap">
          <div className="auth-form-inner">
            <h1>Créer un compte</h1>
            <p className="auth-subtitle">Inscription gratuite – Accès immédiat à la réservation en ligne.</p>
            {error && <div className="flash err">{error}</div>}
            <form onSubmit={handleSubmit}>
              <div className="row"><label htmlFor="nom-reg">Nom complet</label><input id="nom-reg" type="text" name="nom" value={form.nom} onChange={handleChange} required placeholder="Mohamed Alaoui" /></div>
              <div className="row"><label htmlFor="email-reg">E-mail</label><input id="email-reg" type="email" name="email" value={form.email} onChange={handleChange} required placeholder="votre@email.com" /></div>
              <div className="row"><label htmlFor="tel-reg">Téléphone</label><input id="tel-reg" type="text" name="telephone" value={form.telephone} onChange={handleChange} placeholder="06 00 00 00 00" /></div>
              <div className="grid2">
                <div className="row"><label htmlFor="pwd-reg">Mot de passe <small>(6 car. min.)</small></label><input id="pwd-reg" type="password" name="password" value={form.password} onChange={handleChange} required minLength={6} placeholder="••••••••" /></div>
                <div className="row"><label htmlFor="pwd2-reg">Confirmation</label><input id="pwd2-reg" type="password" name="password2" value={form.password2} onChange={handleChange} required placeholder="••••••••" /></div>
              </div>
              <button className="btn accent" type="submit" disabled={loading} style={{ width: '100%', justifyContent: 'center', marginTop: '8px' }}>
                {loading ? 'Création du compte...' : 'Créer mon compte →'}
              </button>
            </form>
            <p className="muted" style={{ marginTop: '20px', textAlign: 'center' }}>Déjà inscrit ? <Link to="/auth/login">Se connecter</Link></p>
          </div>
        </div>
      </div>
      <Footer />
    </>
  )
}

export default Register
