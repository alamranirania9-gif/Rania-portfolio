const $ = (selector) => document.querySelector(selector);

export function displayScore(player, computer) {
  $("#playerScore").textContent = player.score;
  $("#computerScore").textContent = computer.score;
}

export function displayChoices(player, computer) {
  $("#playerChoice").textContent = player.choice || "–";
  $("#computerChoice").textContent = computer.choice || "–";
}

export function displayResult(winner) {
  const results = {
    player: ["Vous avez gagné !", "winner"],
    computer: ["L'ordinateur a gagné !", "loser"],
    draw: ["Égalité !", "draw"],
  };
  const [message, style] = results[winner] ?? ["En attente de votre choix...", ""];
  $("#result").textContent = message;
  $("#result").className = style;
}

export function displayRounds(rounds) {
  $("#rounds").textContent = rounds;
}
