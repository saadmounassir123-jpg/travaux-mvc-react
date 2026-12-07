import { useState, useEffect } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import Header from '../components/Header'
import Footer from '../components/Footer'
import { api } from '../services/api'

function Login({ user, setUser }) {
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [error, setError] = useState('')
  const [loading, setLoading] = useState(false)
  const navigate = useNavigate()

  useEffect(() => {
    if (user) {
      if (user.role === 'admin') navigate('/admin/dashboard', { replace: true })
      else if (user.role === 'client') navigate('/client/dashboard', { replace: true })
      else navigate('/worker/planning', { replace: true })
    }
  }, [user, navigate])

  async function handleSubmit(e) {
    e.preventDefault()
    setError('')
    setLoading(true)
    try {
      const res = await api.post('/auth/login', { email, password })
      const loggedUser = res.data.user
      setUser(loggedUser)
      if (loggedUser.role === 'admin') navigate('/admin/dashboard')
      else if (loggedUser.role === 'client') navigate('/client/dashboard')
      else navigate('/worker/planning')
    } catch (err) {
      setError(err.message || 'Email ou mot de passe incorrect.')
    } finally {
      setLoading(false)
    }
  }

  return (
    <>
      <Header user={user} setUser={setUser} />
      <div className="auth-page">
        {/* Panneau visuel gauche */}
        <div className="auth-visual">
          <img src="/img/default.svg" alt="Espace client LocaOuvriers" loading="lazy" />
          <h2>Bienvenue sur LocaOuvriers</h2>
          <p>Location d'ouvriers qualifiés à la journée. Fiable, rapide, et garanti.</p>
          <div style={{ marginTop: '28px', display: 'flex', flexDirection: 'column', gap: '12px', textAlign: 'left' }}>
            {[['✅', 'Ouvriers vérifiés et assurés'], ['🔄', 'Remplacement garanti'], ['💰', 'Tarif clair à la journée']].map(([icon, text]) => (
              <div key={text} style={{ display: 'flex', alignItems: 'center', gap: '10px', color: 'rgba(255,255,255,.8)', fontSize: '14px' }}>
                <span style={{ fontSize: '20px' }}>{icon}</span> {text}
              </div>
            ))}
          </div>
          {/* Indication des comptes de démo */}
          <div style={{ marginTop: '20px', background: 'rgba(255,255,255,.1)', borderRadius: '10px', padding: '14px', textAlign: 'left', fontSize: '13px', color: 'rgba(255,255,255,.8)' }}>
            <strong style={{ color: 'var(--accent-light)' }}>Comptes de test :</strong><br />
            admin@test.com / admin123<br />
            client@test.com / client123<br />
            ouvrier@test.com / ouvrier123
          </div>
        </div>

        {/* Formulaire de connexion */}
        <div className="auth-form-wrap">
          <div className="auth-form-inner">
            <h1>Se connecter</h1>
            <p className="auth-subtitle">Accédez à votre espace pour gérer vos réservations.</p>
            {error && <div className="flash err">{error}</div>}
            <form onSubmit={handleSubmit}>
              <div className="row">
                <label htmlFor="email-login">Adresse e-mail</label>
                <input id="email-login" type="email" value={email} onChange={e => setEmail(e.target.value)} required autoFocus placeholder="votre@email.com" />
              </div>
              <div className="row">
                <label htmlFor="pwd-login">Mot de passe</label>
                <input id="pwd-login" type="password" value={password} onChange={e => setPassword(e.target.value)} required placeholder="••••••••" />
              </div>
              <button className="btn accent" type="submit" disabled={loading} style={{ width: '100%', justifyContent: 'center', marginTop: '8px' }}>
                {loading ? 'Connexion...' : 'Se connecter →'}
              </button>
            </form>
            <p className="muted" style={{ marginTop: '20px', textAlign: 'center' }}>
              Pas de compte ? <Link to="/auth/register">Inscrivez-vous gratuitement</Link><br />
              <small>Mot de passe oublié ? Contactez l'administrateur.</small>
            </p>
          </div>
        </div>
      </div>
      <Footer />
    </>
  )
}

export default Login
