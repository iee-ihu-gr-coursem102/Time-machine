import { Outlet } from 'react-router-dom';
import { text } from '../i18n/el';
import TopBar from './TopBar';

export default function Layout() {
  return (
    <>
      <TopBar />
      <main>
        <Outlet />
      </main>
      <footer className="footer">
        {text.footer} <a href="https://www.europeana.eu" target="_blank" rel="noopener noreferrer">Europeana</a>
      </footer>
    </>
  );
}
