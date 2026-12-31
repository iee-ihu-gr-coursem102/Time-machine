import { api } from '../api/api';
import { useApi } from '../hooks/useApi';
import { text } from '../i18n/el';
import { formatNumber } from '../utils/format';
import Loading from '../components/Loading';
import ErrorMessage from '../components/ErrorMessage';
import SummaryTiles from './stats/SummaryTiles';
import DecadeChart from './stats/DecadeChart';
import Insights from './stats/Insights';

function StatsHeader({ totals }) {
  const games = `${formatNumber(totals.games)} ${text.stats.gamesWord}`;
  const rounds = `${formatNumber(totals.rounds)} ${text.stats.roundsWord}`;
  return (
    <div className="profile-header">
      <p className="eyebrow">{text.stats.eyebrow}</p>
      <h1>{text.stats.title}</h1>
      <p className="muted">{text.stats.summary}: {games}, {rounds}.</p>
    </div>
  );
}

function StatsContent({ stats }) {
  if (stats.decades.length === 0) {
    return <p className="card muted">{text.stats.empty}</p>;
  }
  return (
    <>
      <SummaryTiles totals={stats.totals} records={stats.records} />
      <DecadeChart decades={stats.decades} />
      <p className="eyebrow">{text.stats.insightsTitle}</p>
      <Insights stats={stats} />
    </>
  );
}

export default function StatsPage() {
  const { data, loading, error } = useApi(api.myStats);
  if (loading) return <Loading />;
  if (error) return <ErrorMessage error={error} />;
  return (
    <section className="profile">
      <StatsHeader totals={data.totals} />
      <StatsContent stats={data} />
    </section>
  );
}
