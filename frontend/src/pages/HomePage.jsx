import { Link } from 'react-router-dom';
import { useAuth } from '../auth/useAuth';
import { text } from '../i18n/el';

function GuestActions() {
  return (
    <div className="hero-actions">
      <Link className="button-link primary" to="/register">{text.nav.register}</Link>
      <Link className="button-link" to="/login">{text.nav.login}</Link>
      <p className="sub">{text.home.needAccount}</p>
    </div>
  );
}

function HeroActions({ loggedIn }) {
  if (!loggedIn) {
    return <GuestActions />;
  }
  return (
    <div className="hero-actions">
      <Link className="button-link primary" to="/play/new">{text.nav.newGame}</Link>
      <Link className="button-link" to="/join">{text.nav.join}</Link>
    </div>
  );
}

function HowToPlay() {
  return (
    <ol className="how">
      <li><strong>{text.home.look}</strong> {text.home.step1}</li>
      <li><strong>{text.home.lock}</strong> {text.home.step2}</li>
      <li><strong>{text.home.win}</strong> {text.home.step3}</li>
    </ol>
  );
}

export default function HomePage() {
  const { user } = useAuth();
  return (
    <section className="hero">
      <p className="eyebrow">{text.home.eyebrow}</p>
      <h1>{text.home.title}</h1>
      <p className="lead">{text.home.lead}</p>
      <HowToPlay />
      <HeroActions loggedIn={Boolean(user)} />
    </section>
  );
}
