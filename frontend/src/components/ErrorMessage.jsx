export default function ErrorMessage({ error }) {
  if (!error) {
    return null;
  }
  return (
    <div className="alert" role="alert">
      {error.message}
    </div>
  );
}
