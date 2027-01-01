import { useState } from 'react';
import { api } from '../../api/api';
import { text } from '../../i18n/el';
import PlayerDot from '../../components/PlayerDot';

function RoleSelect({ role, disabled, onChange }) {
  return (
    <select value={role} disabled={disabled} onChange={(event) => onChange(event.target.value)} aria-label={text.admin.role}>
      <option value="player">{text.admin.player}</option>
      <option value="admin">{text.admin.adminRole}</option>
    </select>
  );
}

export default function UserRow({ user, isMe, onError }) {
  const [row, setRow] = useState(user);
  const changeRole = (role) => api.setUserRole(row.id, role).then((data) => setRow(data.user)).catch(onError);
  const toggleBan = () => api.setUserBanned(row.id, !row.isBanned).then((data) => setRow(data.user)).catch(onError);
  return (
    <tr className={row.isBanned ? 'is-banned' : ''}>
      <td><PlayerDot color={row.color} /> {row.name} {isMe && <span className="tag">{text.admin.you}</span>}</td>
      <td className="muted">{row.email}</td>
      <td><RoleSelect role={row.role} disabled={isMe} onChange={changeRole} /></td>
      <td>{row.isBanned ? text.admin.banned : text.admin.active}</td>
      <td><button type="button" className="ghost small" disabled={isMe} onClick={toggleBan}>{row.isBanned ? text.admin.unban : text.admin.ban}</button></td>
    </tr>
  );
}
