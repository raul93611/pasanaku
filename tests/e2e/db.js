// Test fixtures written straight to MySQL. Every fixture row is named "E2E …"
// so cleanup never touches real data.
const { execFileSync } = require('child_process');

const MYSQL = (process.env.PK_MYSQL || 'docker exec -i lamp-mysql8 mysql --default-character-set=utf8mb4 -udocker -pdocker pasanaku').split(' ');

function sql(query) {
  const out = execFileSync(MYSQL[0], [...MYSQL.slice(1), '-N', '-B', '-e', query], {
    stdio: ['pipe', 'pipe', 'ignore'],
  }).toString().trim();
  return out ? out.split('\n').map(l => l.split('\t')) : [];
}

function cleanup() {
  sql("DELETE FROM pasanakus WHERE nombre LIKE 'E2E %'");
  sql("DELETE FROM personas WHERE nombre LIKE 'E2E %'");
}

// A 3-person pasanaku (orden Ana, Beto, Caro), no payments, plus an empty one.
function seed({ paidAll = false } = {}) {
  cleanup();
  const persona = n => Number(sql(`INSERT INTO personas (nombre, telefono) VALUES ('${n}', '70000000'); SELECT LAST_INSERT_ID();`)[0][0]);
  const pk = n => Number(sql(`INSERT INTO pasanakus (nombre, monto_contribucion, periodo, fecha_inicio) VALUES ('${n}', 100, 'mensual', '2026-12-01'); SELECT LAST_INSERT_ID();`)[0][0]);
  const personas = ['E2E Ana', 'E2E Beto', 'E2E Caro'].map(persona);
  const pkId = pk('E2E Refresh');
  const parts = personas.map((pid, i) => Number(sql(
    `INSERT INTO pasanaku_participantes (pasanaku_id, persona_id, orden) VALUES (${pkId}, ${pid}, ${i + 1}); SELECT LAST_INSERT_ID();`
  )[0][0]));
  if (paidAll) {
    parts.forEach(p => sql(`INSERT INTO pagos (pasanaku_id, participante_id, ronda, monto, fecha_pago) VALUES (${pkId}, ${p}, 1, 100, CURDATE())`));
  }
  const emptyId = pk('E2E Vacío');
  const loneId = persona('E2E Solo');
  return { pkId, emptyId, personas, parts, loneId };
}

module.exports = { sql, seed, cleanup };
