export class Player {
  constructor(name) {
    this.name = name;
    this.score = 0;
    this.choice = "";
  }

  play(choice) {
    this.choice = choice;
  }

  incrementScore() {
    this.score++;
  }

  displayInfo() {
    console.log(`Joueur : ${this.name}\nScore : ${this.score}\nChoix : ${this.choice}`);
  }
}
